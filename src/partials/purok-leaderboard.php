<article class="card purok-leaderboard" aria-labelledby="purok-leaderboard-title">
    <div class="purok-leaderboard-head">
        <div>
            <span class="eyebrow">Community progress</span>
            <h2 id="purok-leaderboard-title">Purok leaderboard</h2>
        </div>
        <span class="purok-leaderboard-period">Collection grades</span>
    </div>
    <p class="purok-leaderboard-intro">Puroks are ranked by how many times collectors have graded their completed collections.</p>

    <?php if (!$purokLeaderboard): ?>
        <p class="purok-leaderboard-empty">Rankings will appear after a collector grades a completed collection.</p>
    <?php else: ?>
        <ol class="purok-rank-list">
            <?php foreach ($purokLeaderboard as $index => $purokRow):
                $rank = $index + 1;
                $gradeCount = (int) $purokRow['grade_count'];
                $topGradeCount = max(1, (int) $purokLeaderboard[0]['grade_count']);
                $gradeShare = max(0, min(100, 100 * $gradeCount / $topGradeCount));
                ?>
                <li class="purok-rank-row">
                    <span class="purok-rank-number rank-<?= $rank ?>"><?= $rank ?></span>
                    <div class="purok-rank-main">
                        <div class="purok-rank-heading">
                            <strong><?= e($purokRow['area_purok']) ?></strong>
                            <b><?= number_format($gradeCount) ?> <?= $gradeCount === 1 ? 'grade' : 'grades' ?></b>
                        </div>
                        <div class="purok-progress" role="img" aria-label="<?= e($purokRow['area_purok']) ?>: <?= number_format($gradeCount) ?> collection grades">
                            <span style="width: <?= number_format($gradeShare, 1, '.', '') ?>%"></span>
                        </div>
                        <small>Collection grading history</small>
                    </div>
                </li>
            <?php endforeach; ?>
        </ol>
    <?php endif; ?>
</article>
