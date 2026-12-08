<article class="card purok-leaderboard" aria-labelledby="purok-leaderboard-title">
    <div class="purok-leaderboard-head">
        <div>
            <span class="eyebrow">Community progress</span>
            <h2 id="purok-leaderboard-title">Purok leaderboard</h2>
        </div>
        <span class="purok-leaderboard-period">Approved bin checks</span>
    </div>
    <p class="purok-leaderboard-intro">Ranked by the share of bins properly sorted in approved collector observations.</p>

    <?php if (!$purokLeaderboard): ?>
        <p class="purok-leaderboard-empty">Rankings will appear after an official approves the first collector bin checks.</p>
    <?php else: ?>
        <ol class="purok-rank-list">
            <?php foreach ($purokLeaderboard as $index => $purokRow):
                $rank = $index + 1;
                $complianceRate = max(0, min(100, (float) $purokRow['compliance_rate']));
                ?>
                <li class="purok-rank-row">
                    <span class="purok-rank-number rank-<?= $rank ?>"><?= $rank ?></span>
                    <div class="purok-rank-main">
                        <div class="purok-rank-heading">
                            <strong><?= e($purokRow['area_purok']) ?></strong>
                            <b><?= number_format($complianceRate, 1) ?>%</b>
                        </div>
                        <div class="purok-progress" role="img" aria-label="<?= e($purokRow['area_purok']) ?>: <?= number_format($complianceRate, 1) ?> percent of bins properly sorted">
                            <span style="width: <?= number_format($complianceRate, 1, '.', '') ?>%"></span>
                        </div>
                        <small><?= number_format((int) $purokRow['proper_bins']) ?> of <?= number_format((int) $purokRow['total_bins']) ?> bins sorted · <?= number_format((int) $purokRow['approved_checks']) ?> approved checks</small>
                    </div>
                </li>
            <?php endforeach; ?>
        </ol>
    <?php endif; ?>
</article>
