<?php

namespace App\Controller\Admin;

use App\Repository\CitaRepository;
use App\Repository\MascotaRepository;
use App\Repository\PagoRepository;
use App\Repository\ServicioRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
final class DashboardController extends AbstractController
{
    #[Route('/admin', name: 'admin_dashboard')]
    public function index(
        CitaRepository $citaRepository,
        MascotaRepository $mascotaRepository,
        PagoRepository $pagoRepository,
        ServicioRepository $servicioRepository,
    ): Response {
        $now = new \DateTimeImmutable();
        $today = $now->setTime(0, 0);
        $tomorrow = $today->modify('+1 day');
        $nextWeek = $now->modify('+7 days');
        $monthStart = $today->modify('first day of this month');
        $nextMonth = $monthStart->modify('first day of next month');
        $chartStart = $today->modify('-6 days');

        $revenueByDay = [];
        for ($day = $chartStart; $day < $tomorrow; $day = $day->modify('+1 day')) {
            $revenueByDay[$day->format('Y-m-d')] = [
                'label' => $day->format('d/m'),
                'total' => 0.0,
            ];
        }

        foreach ($pagoRepository->findCompletedBetween($chartStart, $tomorrow) as $pago) {
            $createdAt = $pago->getCreatedAt();
            if ($createdAt === null) {
                continue;
            }

            $key = $createdAt->format('Y-m-d');
            if (isset($revenueByDay[$key])) {
                $revenueByDay[$key]['total'] += (float) $pago->getImporte();
            }
        }

        $maxDailyRevenue = max(array_column($revenueByDay, 'total')) ?: 1;
        $revenueSeries = [];
        foreach ($revenueByDay as $day) {
            $day['percentage'] = max(5, (int) round($day['total'] / $maxDailyRevenue * 100));
            $revenueSeries[] = $day;
        }

        $sizeCounts = array_column($mascotaRepository->getSizeDistribution(), 'mascotaCount', 'tamano');
        $serviceRows = $servicioRepository->findActiveWithRequestCounts();
        usort($serviceRows, static fn (array $first, array $second): int => (int) $second['requestCount'] <=> (int) $first['requestCount']);
        $sizeDistribution = [];
        foreach (['Pequeño', 'Mediano', 'Grande'] as $size) {
            $sizeDistribution[] = [
                'name' => $size,
                'count' => (int) ($sizeCounts[$size] ?? 0),
            ];
        }

        return $this->render('admin/dashboard/index.html.twig', [
            'appointmentsToday' => $citaRepository->countBetween($today, $tomorrow),
            'petCount' => $mascotaRepository->count([]),
            'monthlyRevenue' => $pagoRepository->sumCompletedBetween($monthStart, $nextMonth),
            'activeServices' => count($serviceRows),
            'revenueSeries' => $revenueSeries,
            'popularServices' => array_slice($serviceRows, 0, 4),
            'sizeDistribution' => $sizeDistribution,
            'upcomingAppointments' => $citaRepository->findUpcomingForDashboard($now, $nextWeek),
        ]);
    }
}
