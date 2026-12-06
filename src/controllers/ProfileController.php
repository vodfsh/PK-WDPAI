<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Session;
use App\Models\DailyPractice;
use App\Models\User;
use App\Repositories\PracticeRepository;
use App\Repositories\UserRepository;

final class ProfileController extends AppController
{
    private const PER_PAGE = 10;
    private const DAILY_DAYS = 365;

    public function __construct(
        private readonly UserRepository $users = new UserRepository(),
        private readonly PracticeRepository $practice = new PracticeRepository(),
    ) {}

    public function index(): void
    {
        $userId = Session::userId();

        if (null === $userId) {
            $this->redirect('/login');
        }

        $user = $this->users->findById($userId);

        if (null === $user) {
            $this->redirect('/login');
        }

        $this->showProfile($user, '/profile', 'Your profile');
    }

    public function show(string $username): void
    {
        $user = $this->users->findByUsername($username);

        if (null === $user) {
            http_response_code(404);
            $this->render('not-found', ['pageTitle' => 'Profile not found']);

            return;
        }

        $this->showProfile($user, '/profile/'.rawurlencode($user->username), $user->username);
    }

    private function showProfile(User $user, string $paginationBase, string $pageTitle): void
    {
        $total = $this->practice->countHistoryForUser($user->id);
        $pageCount = max(1, (int) ceil($total / self::PER_PAGE));
        $requestedPage = $_GET['page'] ?? '1';
        $page = min($pageCount, max(1, (int) (is_string($requestedPage) ? $requestedPage : '1')));
        $daily = $this->practice->dailyForUser($user->id, self::DAILY_DAYS);
        $chart = $this->buildChart($daily);
        $calendar = $this->buildCalendar($daily);

        $this->render('profile', [
            'pageTitle' => $pageTitle,
            'profileUser' => $user->username,
            'profileCreatedAt' => $user->createdAt,
            'stats' => $this->practice->statsForUser($user->id),
            'history' => $this->practice->historyForUser(
                $user->id,
                self::PER_PAGE,
                ($page - 1) * self::PER_PAGE,
            ),
            'historyTotal' => $total,
            'chartHasData' => $chart['hasData'],
            'chartWidth' => $chart['width'],
            'chartHeight' => $chart['height'],
            'chartLeft' => $chart['left'],
            'chartRight' => $chart['right'],
            'chartGridLines' => $chart['gridLines'],
            'chartSpeedTicks' => $chart['speedTicks'],
            'chartAccuracyTicks' => $chart['accuracyTicks'],
            'chartXLabels' => $chart['xLabels'],
            'chartSpeedPoints' => $chart['speedPoints'],
            'chartAccuracyPoints' => $chart['accuracyPoints'],
            'calendarHasData' => $calendar['hasData'],
            'calendarWeekCount' => $calendar['weekCount'],
            'calendarWeeks' => $calendar['weeks'],
            'calendarMonths' => $calendar['months'],
            'page' => $page,
            'pageCount' => $pageCount,
            'paginationBase' => $paginationBase,
        ]);
    }

    /**
     * @param list<DailyPractice> $daily
     *
     * @return array{
     *     hasData: bool,
     *     width: int,
     *     height: int,
     *     left: int,
     *     right: int,
     *     top: int,
     *     bottom: int,
     *     speedScaleMax: int,
     *     gridLines: list<float>,
     *     speedTicks: list<array{label: string, y: float}>,
     *     accuracyTicks: list<array{label: string, y: float}>,
     *     xLabels: list<array{label: string, x: float}>,
     *     speedPoints: list<string>,
     *     accuracyPoints: list<string>
     * }
     */
    private function buildChart(array $daily): array
    {
        $days = array_slice($daily, -30);
        $width = 680;
        $height = 240;
        $left = 52;
        $right = 52;
        $top = 18;
        $bottom = 32;
        $plotWidth = $width - $left - $right;
        $plotHeight = $height - $top - $bottom;
        $maxSpeed = 1.0;

        foreach ($days as $day) {
            $maxSpeed = max($maxSpeed, $day->topNpm);
        }

        // Round the speed scale up to a clean multiple so the ticks are readable.
        $speedScaleMax = max(20, (int) (ceil($maxSpeed / 20) * 20));

        $gridLines = [];
        $speedTicks = [];
        $accuracyTicks = [];

        foreach ([0.0, 0.25, 0.5, 0.75, 1.0] as $ratio) {
            $y = round($height - $bottom - $ratio * $plotHeight, 1);
            $gridLines[] = $y;
            $speedTicks[] = ['label' => number_format($speedScaleMax * $ratio, 0), 'y' => $y];
            $accuracyTicks[] = ['label' => number_format(100 * $ratio, 0).'%', 'y' => $y];
        }

        $speedPoints = [];
        $accuracyPoints = [];
        $count = count($days);

        foreach ($days as $index => $day) {
            $x = $count > 1 ? $left + $index * $plotWidth / ($count - 1) : $left + $plotWidth / 2;
            $speedY = $height - $bottom - ($day->topNpm / $speedScaleMax) * $plotHeight;
            $accuracyY = $height - $bottom - ($day->avgAccuracy / 100) * $plotHeight;

            $speedPoints[] = round($x, 1).','.round($speedY, 1);
            $accuracyPoints[] = round($x, 1).','.round($accuracyY, 1);
        }

        $xLabels = [];

        if ($count > 0) {
            $labelCount = min(5, $count);
            $seen = [];

            for ($i = 0; $i < $labelCount; ++$i) {
                $index = $labelCount > 1 ? (int) round($i * ($count - 1) / ($labelCount - 1)) : 0;

                if (isset($seen[$index])) {
                    continue;
                }

                $seen[$index] = true;
                $x = $count > 1 ? $left + $index * $plotWidth / ($count - 1) : $left + $plotWidth / 2;
                $xLabels[] = ['label' => $days[$index]->day->format('M j'), 'x' => round($x, 1)];
            }
        }

        return [
            'hasData' => [] !== $days,
            'width' => $width,
            'height' => $height,
            'left' => $left,
            'right' => $right,
            'top' => $top,
            'bottom' => $bottom,
            'speedScaleMax' => $speedScaleMax,
            'gridLines' => $gridLines,
            'speedTicks' => $speedTicks,
            'accuracyTicks' => $accuracyTicks,
            'xLabels' => $xLabels,
            'speedPoints' => $speedPoints,
            'accuracyPoints' => $accuracyPoints,
        ];
    }

    /**
     * @param list<DailyPractice> $daily
     *
     * @return array{
     *     hasData: bool,
     *     weekCount: int,
     *     weeks: list<list<array{date: string, level: int, label: string, future: bool}>>,
     *     months: list<array{label: string, span: int}>
     * }
     */
    private function buildCalendar(array $daily): array
    {
        $today = new \DateTimeImmutable('today');
        $start = $today->modify('-364 days');
        $start = $start->modify('-'.(int) $start->format('w').' days');
        $end = $today->modify('+'.(6 - (int) $today->format('w')).' days');

        $practiceByDay = [];

        foreach ($daily as $entry) {
            $practiceByDay[$entry->day->format('Y-m-d')] = $entry;
        }

        $weeks = [];
        $week = [];
        $cursor = $start;

        while ($cursor <= $end) {
            $key = $cursor->format('Y-m-d');
            $future = $cursor > $today;
            $sessions = $future ? 0 : ($practiceByDay[$key]->sessions ?? 0);

            $week[] = [
                'date' => $key,
                'level' => 0 === $sessions ? 0 : min(4, $sessions),
                'label' => $future ? '' : $cursor->format('M j, Y').' - '.$sessions.' session'.(1 === $sessions ? '' : 's'),
                'future' => $future,
            ];

            if (7 === count($week)) {
                $weeks[] = $week;
                $week = [];
            }

            $cursor = $cursor->modify('+1 day');
        }

        $months = [];
        $currentMonth = null;

        foreach ($weeks as $weekDays) {
            $monthKey = (new \DateTimeImmutable($weekDays[0]['date']))->format('Y-m');

            if ($monthKey === $currentMonth) {
                ++$months[count($months) - 1]['span'];
            } else {
                $months[] = [
                    'label' => (new \DateTimeImmutable($weekDays[0]['date']))->format('M'),
                    'span' => 1,
                ];
                $currentMonth = $monthKey;
            }
        }

        return [
            'hasData' => [] !== $daily,
            'weekCount' => count($weeks),
            'weeks' => $weeks,
            'months' => $months,
        ];
    }
}
