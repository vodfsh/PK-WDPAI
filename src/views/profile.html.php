<?php

/**
 * @var string                                                           $profileUser
 * @var DateTimeImmutable                                                $profileCreatedAt
 * @var UserStats                                                        $stats
 * @var PracticeHistoryEntry[]                                           $history
 * @var int                                                              $historyTotal
 * @var bool                                                             $chartHasData
 * @var int                                                              $chartWidth
 * @var int                                                              $chartHeight
 * @var int                                                              $chartLeft
 * @var int                                                              $chartRight
 * @var float[]                                                          $chartGridLines
 * @var array{label: string, y: float}[]                                 $chartSpeedTicks
 * @var array{label: string, y: float}[]                                 $chartAccuracyTicks
 * @var array{label: string, x: float}[]                                 $chartXLabels
 * @var string[]                                                         $chartSpeedPoints
 * @var string[]                                                         $chartAccuracyPoints
 * @var bool                                                             $calendarHasData
 * @var int                                                              $calendarWeekCount
 * @var array{date: string, level: int, label: string, future: bool}[][] $calendarWeeks
 * @var array{label: string, span: int}[]                                $calendarMonths
 * @var int                                                              $page
 * @var int                                                              $pageCount
 * @var string                                                           $paginationBase
 */

use App\Models\PracticeHistoryEntry;
use App\Models\UserStats;

?>
<section class="card profile-section">
  <h2 class="sr-only">Profile</h2>
  <img alt="profile picture" />
  <span class="username"><?= htmlspecialchars($profileUser); ?></span>
  <div class="grow"></div>
  <span
    >member since
    <?= htmlspecialchars($profileCreatedAt->format('M Y')); ?></span
  >
</section>

<section class="stats-section">
  <h2 class="sr-only">Statistics</h2>
  <div class="card">
    <h3>top speed</h3>
    <span><?= htmlspecialchars(number_format($stats->topSpeed, 0)); ?></span><span class="constant">npm</span>
  </div>
  <div class="card">
    <h3>avg accuracy</h3>
    <span><?= htmlspecialchars(number_format($stats->avgAccuracy, 1)); ?></span><span class="constant">%</span>
  </div>
  <div class="card">
    <h3>sessions completed</h3>
    <span><?= htmlspecialchars(number_format($stats->sessionsCompleted)); ?></span>
  </div>
  <div class="card">
    <h3>keys pressed</h3>
    <span><?= htmlspecialchars(number_format($stats->keysPressed)); ?></span>
  </div>
  <div class="card">
    <h3>practice time</h3>
    <span><?= $stats->practiceHours(); ?></span><span class="constant">h</span>
    <span><?= $stats->practiceMinutes(); ?></span><span class="constant">m</span>
  </div>
</section>

<section class="card">
  <h2>Speed and Accuracy</h2>
  <?php if (!$chartHasData) { ?>
  <p class="muted">No practice data yet.</p>
  <?php } else { ?>
  <div class="chart-legend small">
    <span><i class="legend-dot speed"></i> top speed (npm)</span>
    <span><i class="legend-dot accuracy"></i> avg accuracy (%)</span>
  </div>
  <svg
    class="profile-chart"
    viewBox="0 0 <?= $chartWidth; ?> <?= $chartHeight; ?>"
    role="img"
    aria-label="Top speed and average accuracy over the last 30 days"
  >
    <?php foreach ($chartGridLines as $y) { ?>
    <line
      class="chart-grid"
      x1="<?= $chartLeft; ?>"
      y1="<?= $y; ?>"
      x2="<?= $chartWidth - $chartRight; ?>"
      y2="<?= $y; ?>"
    />
    <?php } ?>
    <?php foreach ($chartSpeedTicks as $tick) { ?>
    <text class="chart-label" x="<?= $chartLeft - 8; ?>" y="<?= $tick['y'] + 4; ?>" text-anchor="end">
      <?= htmlspecialchars($tick['label']); ?>
    </text>
    <?php } ?>
    <?php foreach ($chartAccuracyTicks as $tick) { ?>
    <text class="chart-label" x="<?= $chartWidth - $chartRight + 8; ?>" y="<?= $tick['y'] + 4; ?>" text-anchor="start">
      <?= htmlspecialchars($tick['label']); ?>
    </text>
    <?php } ?>
    <?php foreach ($chartXLabels as $label) { ?>
    <text class="chart-label" x="<?= $label['x']; ?>" y="<?= $chartHeight - 8; ?>" text-anchor="middle">
      <?= htmlspecialchars($label['label']); ?>
    </text>
    <?php } ?>
    <polyline class="chart-line speed" points="<?= htmlspecialchars(implode(' ', $chartSpeedPoints)); ?>" />
    <polyline class="chart-line accuracy" points="<?= htmlspecialchars(implode(' ', $chartAccuracyPoints)); ?>" />
  </svg>
  <?php } ?>
</section>

<section class="card">
  <h2>Calendar</h2>
  <?php if (!$calendarHasData) { ?>
  <p class="muted">No practice data yet.</p>
  <?php } else { ?>
  <div class="calendar">
    <div class="calendar-scroll">
      <div class="calendar-inner">
        <div class="calendar-corner"></div>
        <div
          class="calendar-months"
          style="grid-template-columns: repeat(<?= $calendarWeekCount; ?>, var(--calendar-cell))"
        >
          <?php foreach ($calendarMonths as $month) { ?>
          <span style="grid-column: span <?= $month['span']; ?>"><?= htmlspecialchars($month['label']); ?></span>
          <?php } ?>
        </div>
        <div class="calendar-weekdays">
          <span></span>
          <span>Mon</span>
          <span></span>
          <span>Wed</span>
          <span></span>
          <span>Fri</span>
          <span></span>
        </div>
        <div class="calendar-grid" role="img" aria-label="Practice activity over the last year">
          <?php foreach ($calendarWeeks as $week) { ?>
          <?php foreach ($week as $cell) { ?>
          <span
            class="calendar-day level-<?= $cell['level']; ?><?= $cell['future'] ? ' future' : ''; ?>"
            title="<?= htmlspecialchars($cell['label']); ?>"
          ></span>
          <?php } ?>
          <?php } ?>
        </div>
      </div>
    </div>
    <div class="calendar-legend small muted">
      <span>Less</span>
      <span class="calendar-day level-0"></span>
      <span class="calendar-day level-1"></span>
      <span class="calendar-day level-2"></span>
      <span class="calendar-day level-3"></span>
      <span class="calendar-day level-4"></span>
      <span>More</span>
    </div>
  </div>
  <?php } ?>
</section>

<section class="card" id="practice-history">
  <h2>
    Practice History
    <span class="small muted"
      >(<?= htmlspecialchars(number_format($historyTotal)); ?>
      sessions)</span
    >
  </h2>
  <table>
    <thead>
      <tr>
        <th>date</th>
        <th>mode</th>
        <th>duration</th>
        <th>npm</th>
        <th>accuracy</th>
        <th>score</th>
      </tr>
    </thead>
    <tbody>
      <?php if ([] === $history) { ?>
      <tr>
        <td colspan="6" class="muted">No practice sessions yet.</td>
      </tr>
      <?php } ?>
      <?php foreach ($history as $entry) { ?>
      <tr>
        <td>
          <time datetime="<?= htmlspecialchars($entry->playedAt->format(DateTimeInterface::ATOM)); ?>">
            <?= htmlspecialchars($entry->playedAt->format('M j, Y H:i')); ?>
          </time>
        </td>
        <td><?= htmlspecialchars($entry->modeKey); ?></td>
        <td><?= htmlspecialchars($entry->durationLabel()); ?></td>
        <td><?= htmlspecialchars(number_format($entry->npm, 0)); ?></td>
        <td><?= htmlspecialchars(number_format($entry->accuracy, 1)); ?>%</td>
        <td><?= htmlspecialchars(number_format($entry->score)); ?></td>
      </tr>
      <?php } ?>
    </tbody>
  </table>

  <div class="flex">
    <span class="grow"></span>
    <div class="pagination small">
      <?php if (1 !== $page) { ?>
      <a
        class="btn btn-outline small"
        href="<?= htmlspecialchars($paginationBase.'?page='.($page - 1).'#practice-history'); ?>"
        >Prev</a
      >
      <?php } else { ?>
      <span class="btn btn-outline small" aria-disabled="true">Prev</span>
      <?php } ?>
      <span
        >Page
        <?= $page; ?>
        /
        <?= $pageCount; ?></span
      >
      <?php if ($pageCount !== $page) { ?>
      <a
        class="btn btn-outline small"
        href="<?= htmlspecialchars($paginationBase.'?page='.($page + 1).'#practice-history'); ?>"
        >Next</a
      >
      <?php } else { ?>
      <span class="btn btn-outline small" aria-disabled="true">Next</span>
      <?php } ?>
    </div>
  </div>
</section>
