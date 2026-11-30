<?php

namespace App\Controller\Admin;

use App\Entity\Cita;
use App\Form\CitaType;
use App\Repository\CitaRepository;
use App\Service\DisponibilidadCitas;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
#[Route('/admin/cita')]
final class CitaController extends AbstractController
{
    #[Route(name: 'app_cita_index', methods: ['GET'])]
    public function index(CitaRepository $citaRepository): Response
    {
        return $this->renderIndex($citaRepository);
    }


    #[Route('/new', name: 'app_cita_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        CitaRepository $citaRepository,
        DisponibilidadCitas $disponibilidadCitas,
    ): Response {
        $cita = new Cita();
        $form = $this->createForm(CitaType::class, $cita);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $guardada = $this->guardarSiDisponible($cita, $entityManager, $disponibilidadCitas);
            if (!$guardada) {
                $form->get('inicio')->addError(new FormError('Ese horario se solapa con una cita pendiente o confirmada.'));
            } else {
                return $this->redirectToRoute('app_cita_index', [], Response::HTTP_SEE_OTHER);
            }
        }

        return $this->renderIndex($citaRepository, [
            'title' => 'Nueva cita',
            'description' => 'Programa una cita y asigna la mascota correspondiente.',
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id}/edit', name: 'app_cita_edit', methods: ['GET', 'POST'])]
    public function edit(
        Request $request,
        Cita $cita,
        EntityManagerInterface $entityManager,
        CitaRepository $citaRepository,
        DisponibilidadCitas $disponibilidadCitas,
    ): Response {
        $form = $this->createForm(CitaType::class, $cita);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $guardada = $this->guardarSiDisponible($cita, $entityManager, $disponibilidadCitas);
            if (!$guardada) {
                $form->get('inicio')->addError(new FormError('Ese horario se solapa con otra cita pendiente o confirmada.'));
            } else {
                return $this->redirectToRoute('app_cita_index', [], Response::HTTP_SEE_OTHER);
            }
        }

        return $this->renderIndex($citaRepository, [
            'title' => 'Editar cita',
            'description' => 'Actualiza la programación y los datos de esta cita.',
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id}/estado', name: 'app_cita_estado', methods: ['POST'])]
    public function updateStatus(
        Request $request,
        Cita $cita,
        EntityManagerInterface $entityManager,
        DisponibilidadCitas $disponibilidadCitas,
    ): Response {
        if (!$this->isCsrfTokenValid('cita_estado_'.$cita->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('El formulario de cambio de estado ha caducado. Recarga la página e inténtalo de nuevo.');
        }

        $nuevoEstado = $request->request->getString('estado');
        $estadosPermitidos = match ($cita->getEstado()) {
            'Pendiente' => ['Confirmada', 'Cancelada'],
            'Confirmada' => ['Cancelada'],
            default => [],
        };

        if (!in_array($nuevoEstado, $estadosPermitidos, true)) {
            $this->addFlash('error', 'No se puede aplicar ese cambio al estado actual de la cita.');

            return $this->redirectToRoute('app_cita_index', [], Response::HTTP_SEE_OTHER);
        }

        $disponibilidadCitas->ejecutarConBloqueo(function () use ($cita, $nuevoEstado, $entityManager): void {
            $cita->setEstado($nuevoEstado);
            $cita->setUpdatedAt(new \DateTime());
            $entityManager->flush();
        });

        $this->addFlash('success', $nuevoEstado === 'Cancelada'
            ? 'La cita se ha cancelado y su horario vuelve a estar disponible.'
            : 'La cita se ha confirmado.');

        return $this->redirectToRoute('app_cita_index', [], Response::HTTP_SEE_OTHER);
    }

    private function renderIndex(CitaRepository $citaRepository, ?array $modal = null): Response
    {
        return $this->render('admin/cita/index.html.twig', [
            'citas' => $citaRepository->findBy([], ['inicio' => 'DESC']),
            'modal' => $modal ? $modal + [
                'closeUrl' => $this->generateUrl('app_cita_index'),
                'formTemplate' => 'admin/cita/_form.html.twig',
                'submitLabel' => 'Guardar cita',
            ] : null,
        ]);
    }

    private function guardarSiDisponible(Cita $cita, EntityManagerInterface $entityManager, DisponibilidadCitas $disponibilidadCitas): bool
    {
        return $disponibilidadCitas->ejecutarConBloqueo(function () use ($cita, $entityManager, $disponibilidadCitas): bool {
            $inicio = $cita->getInicio();
            $fin = $cita->getFin();

            if (in_array($cita->getEstado(), ['Pendiente', 'Confirmada'], true)
                && $inicio !== null
                && $fin !== null
                && $disponibilidadCitas->hayConflicto($inicio, $fin, $cita)) {
                return false;
            }

            if ($cita->getId() === null) {
                $cita->setCreatedAt(new \DateTimeImmutable());
                $entityManager->persist($cita);
            } else {
                $cita->setUpdatedAt(new \DateTime());
            }
            $entityManager->flush();

            return true;
        });
    }
}