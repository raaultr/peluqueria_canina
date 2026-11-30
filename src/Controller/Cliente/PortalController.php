<?php

namespace App\Controller\Cliente;

use App\Entity\Cita;
use App\Entity\CitaServicio;
use App\Entity\Mascota;
use App\Entity\Servicio;
use App\Entity\User;
use App\Form\SolicitudCitaType;
use App\Repository\CitaRepository;
use App\Repository\MascotaRepository;
use App\Repository\ServicioRepository;
use App\Repository\ServicioTarifaRepository;
use App\Service\DisponibilidadCitas;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_CLIENTE')]
#[Route('/cliente')]
final class PortalController extends AbstractController
{
    #[Route('/perfil', name: 'app_portal_cliente_perfil', methods: ['GET'])]
    public function profile(): Response
    {
        return $this->render('cliente/perfil.html.twig', [
            'cliente' => $this->getCliente(),
        ]);
    }

    #[Route('/citas', name: 'app_portal_cliente_citas', methods: ['GET'])]
    public function appointments(CitaRepository $citaRepository): Response
    {
        $cliente = $this->getCliente();

        return $this->render('cliente/citas.html.twig', [
            'cliente' => $cliente,
            'citas' => $citaRepository->findForCliente($cliente),
        ]);
    }

    #[Route('/citas/nueva', name: 'app_portal_cliente_reserva', methods: ['GET', 'POST'])]
    public function book(
        Request $request,
        EntityManagerInterface $entityManager,
        DisponibilidadCitas $disponibilidadCitas,
        MascotaRepository $mascotaRepository,
        ServicioRepository $servicioRepository,
        ServicioTarifaRepository $tarifaRepository,
    ): Response {
        $cliente = $this->getCliente();
        $mascotas = $mascotaRepository->findBy(['cliente' => $cliente], ['nombre' => 'ASC']);
        $servicios = $servicioRepository->findBy(['activo' => true], ['nombre' => 'ASC']);
        $servicioId = $request->query->getInt('servicio');
        $servicioSeleccionado = $servicioId > 0
            ? $servicioRepository->findOneBy(['id' => $servicioId, 'activo' => true])
            : null;
        $form = $this->createForm(SolicitudCitaType::class, null, [
            'mascotas' => $mascotas,
            'servicios' => $servicios,
            'servicioSeleccionado' => $servicioSeleccionado,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $mascota = $form->get('mascota')->getData();
            $servicio = $form->get('servicio')->getData();
            $inicio = $form->get('inicio')->getData();

            if (!$mascota instanceof Mascota || !$servicio instanceof Servicio || !$inicio instanceof \DateTime) {
                throw $this->createNotFoundException();
            }

            $tarifa = $tarifaRepository->findOneBy([
                'servicio' => $servicio,
                'tamano' => $mascota->getTamano(),
            ]);

            if ($tarifa?->getPrecio() === null || $servicio->getDuracionMins() === null) {
                $form->get('servicio')->addError(new FormError('Este servicio no tiene tarifa o duración configurada para tu mascota. Contacta con PAWS para solicitar una cita.'));
            } else {
                $fin = (clone $inicio)->modify(sprintf('+%d minutes', $servicio->getDuracionMins()));
                $cita = (new Cita())
                    ->setMascota($mascota)
                    ->setInicio($inicio)
                    ->setFin($fin)
                    ->setEstado('Pendiente')
                    ->setNotas($form->get('notas')->getData())
                    ->setCreatedAt(new \DateTimeImmutable());
                $citaServicio = (new CitaServicio())
                    ->setServicio($servicio)
                    ->setPrecioAplicado($tarifa->getPrecio())
                    ->setDuracionAplicada($servicio->getDuracionMins());
                $cita->addCitaServicio($citaServicio);

                $reservada = $disponibilidadCitas->ejecutarConBloqueo(function () use ($disponibilidadCitas, $inicio, $fin, $entityManager, $cita, $citaServicio): bool {
                    if ($disponibilidadCitas->hayConflicto($inicio, $fin)) {
                        return false;
                    }

                    $entityManager->persist($cita);
                    $entityManager->persist($citaServicio);
                    $entityManager->flush();

                    return true;
                });

                if (!$reservada) {
                    $form->get('inicio')->addError(new FormError('Ese horario está ocupado. Elige otra fecha u hora; las citas pendientes y confirmadas reservan su intervalo completo.'));
                } else {
                    $this->addFlash('success', 'Tu solicitud de cita se ha enviado. El equipo de PAWS revisará la fecha y te confirmará la reserva.');

                    return $this->redirectToRoute('app_portal_cliente_citas', [], Response::HTTP_SEE_OTHER);
                }
            }
        }

        return $this->render('cliente/reserva.html.twig', [
            'cliente' => $cliente,
            'form' => $form->createView(),
            'tieneMascotas' => $mascotas !== [],
            'tieneServicios' => $servicios !== [],
        ]);
    }

    #[Route('/citas/disponibilidad', name: 'app_portal_cliente_disponibilidad', methods: ['GET'])]
    public function availability(Request $request, DisponibilidadCitas $disponibilidadCitas): JsonResponse
    {
        $fecha = $request->query->get('fecha');
        if (!is_string($fecha) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
            return new JsonResponse(['error' => 'Indica una fecha válida.'], Response::HTTP_BAD_REQUEST);
        }

        $dia = \DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
        if (!$dia || $dia->format('Y-m-d') !== $fecha) {
            return new JsonResponse(['error' => 'Indica una fecha válida.'], Response::HTTP_BAD_REQUEST);
        }

        $citas = $disponibilidadCitas->obtenerCitasOcupadasDelDia($dia);

        $response = new JsonResponse([
            'citas' => array_map(static fn (Cita $cita): array => [
                'inicio' => $cita->getInicio()?->format('Y-m-d\TH:i'),
                'fin' => $cita->getFin()?->format('Y-m-d\TH:i'),
            ], $citas),
        ]);
        $response->headers->set('Cache-Control', 'no-store');

        return $response;
    }

    #[Route('/mascotas', name: 'app_portal_cliente_mascotas', methods: ['GET'])]
    public function pets(MascotaRepository $mascotaRepository): Response
    {
        $cliente = $this->getCliente();

        return $this->render('cliente/mascotas.html.twig', [
            'cliente' => $cliente,
            'mascotas' => $mascotaRepository->findBy(['cliente' => $cliente], ['nombre' => 'ASC']),
        ]);
    }

    private function getCliente(): User
    {
        $user = $this->getUser();

        if (!$user instanceof User || !in_array('ROLE_CLIENTE', $user->getRoles(), true)) {
            throw $this->createAccessDeniedException();
        }

        return $user;
    }
}
