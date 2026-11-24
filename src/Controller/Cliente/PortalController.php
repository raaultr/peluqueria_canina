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
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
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

                $entityManager->persist($cita);
                $entityManager->persist($citaServicio);
                $entityManager->flush();

                $this->addFlash('success', 'Tu solicitud de cita se ha enviado. El equipo de PAWS revisará la fecha y te confirmará la reserva.');

                return $this->redirectToRoute('app_portal_cliente_citas', [], Response::HTTP_SEE_OTHER);
            }
        }

        return $this->render('cliente/reserva.html.twig', [
            'cliente' => $cliente,
            'form' => $form->createView(),
            'tieneMascotas' => $mascotas !== [],
            'tieneServicios' => $servicios !== [],
        ]);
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
