<article class="card purok-leaderboard" aria-labelledby="purok-leaderboard-title">
    <div class="purok-leaderboard-head">
        <div>
            <span class="eyebrow">Community progress</span>
            <h2 id="purok-leaderboard-title">Purok leaderboard</h2>
        </div>
        <span class="purok-leaderboard-period">Total points</span>
    </div>
    <p class="purok-leaderboard-intro">Puroks are ranked by total points earned from collector grades.</p>

    <?php if (!$purokLeaderboard): ?>
        <p class="purok-leaderboard-empty">Rankings will appear after a collector grades a completed collection.</p>
    <?php else: ?>
        <ol class="purok-rank-list">
            <?php foreach ($purokLeaderboard as $index => $purokRow):
                $rank = $index + 1;
                $totalPoints = (int) ($purokRow['total_points'] ?? 0);
                $gradeCount = (int) ($purokRow['grade_count'] ?? 0);
                $topPoints = max(1, (int) ($purokLeaderboard[0]['total_points'] ?? 0));
                $pointShare = max(0, min(100, 100 * $totalPoints / $topPoints));
                ?>
                <li class="purok-rank-row">
                    <span class="purok-rank-number rank-<?= $rank ?>"><?= $rank ?></span>
                    <div class="purok-rank-main">
                        <div class="purok-rank-heading">
                            <strong><?= e($purokRow['area_purok']) ?></strong>
                            <b><?= number_format($totalPoints) ?> <?= $totalPoints === 1 ? 'pt' : 'pts' ?></b>
                        </div>
                        <div class="purok-progress" role="img" aria-label="<?= e($purokRow['area_purok']) ?>: <?= number_format($totalPoints) ?> total points">
                            <span style="width: <?= number_format($pointShare, 1, '.', '') ?>%"></span>
                        </div>
                        <small><?= number_format($gradeCount) ?> <?= $gradeCount === 1 ? 'collection grade' : 'collection grades' ?></small>
                    </div>
                </li>
            <?php endforeach; ?>
        </ol>
    <?php endif; ?>
</article>
