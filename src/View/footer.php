<?php
declare(strict_types=1);

/** @var ?ProfilUsaha $profilUsaha */
$namaUsahaFooter = (isset($profilUsaha) && $profilUsaha instanceof ProfilUsaha)
    ? $profilUsaha->getNamaUsaha()
    : 'UMKM DSM';
?>
    </main>
    <footer class="footer">
        <?php if (isset($profilUsaha) && $profilUsaha instanceof ProfilUsaha): ?>
            <p>
                <strong><?= h($profilUsaha->getNamaUsaha()) ?></strong>
                &mdash; <?= h($profilUsaha->getAlamat()) ?>
                | WA: <?= h($profilUsaha->getKontakWa()) ?>
                <?php if ($profilUsaha->getJamOperasional() !== null): ?>
                    | Jam Operasional: <?= h($profilUsaha->getJamOperasional()) ?>
                <?php endif; ?>
            </p>
        <?php endif; ?>
        <p>&copy; <?= date('Y') ?> <?= h($namaUsahaFooter) ?> - Tugas Besar Pemrograman Lanjut</p>
    </footer>
</body>
</html>