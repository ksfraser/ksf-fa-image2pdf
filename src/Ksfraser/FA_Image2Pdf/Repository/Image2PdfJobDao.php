<?php
declare(strict_types=1);

namespace Ksfraser\FA_Image2Pdf\Repository;

/**
 * DAO for 0_ksf_image2pdf_jobs.
 *
 * Only own-module tables are touched here.
 *
 * @since 1.0.0
 * @BABOK Related: FR-I2P-001
 */
class Image2PdfJobDao
{
    private $table;

    public function __construct()
    {
        $this->table = TB_PREF . 'ksf_image2pdf_jobs';
    }

    public function getById(int $id): ?array
    {
        $sql = "SELECT * FROM {$this->table} WHERE id = " . (int) $id . " LIMIT 1";
        $res = db_query($sql, 'Could not get image2pdf job');
        if (!$res) {
            return null;
        }
        $row = db_fetch_assoc($res);
        return $row === false ? null : $row;
    }

    public function listJobs(int $limit = 50): array
    {
        $sql = "SELECT * FROM {$this->table} ORDER BY created_ts DESC LIMIT " . (int) $limit;
        $res = db_query($sql, 'Could not list image2pdf jobs');
        $rows = [];
        while ($row = db_fetch_assoc($res)) {
            $rows[] = $row;
        }
        return $rows;
    }

    public function create(string $jobRef, string $sourcePath, string $mime, int $size): int
    {
        $sql = "INSERT INTO {$this->table}
            (job_ref, source_image, source_mime, source_size, status, created_ts)
            VALUES (
                '" . mysqli_real_escape_string($GLOBALS['db'], $jobRef) . "',
                '" . mysqli_real_escape_string($GLOBALS['db'], $sourcePath) . "',
                '" . mysqli_real_escape_string($GLOBALS['db'], $mime) . "',
                " . (int) $size . ",
                'uploaded', NOW()
            )";
        if (!db_query($sql, 'Could not create image2pdf job')) {
            return 0;
        }
        return (int) db_insert_id();
    }

    public function updateOcr(int $jobId, string $text, string $engine, string $language): bool
    {
        $sql = "UPDATE {$this->table}
            SET ocr_text = '" . mysqli_real_escape_string($GLOBALS['db'], $text) . "',
                ocr_engine = '" . mysqli_real_escape_string($GLOBALS['db'], $engine) . "',
                ocr_language = '" . mysqli_real_escape_string($GLOBALS['db'], $language) . "'
            WHERE id = " . (int) $jobId;
        return (bool) db_query($sql, 'Could not update image2pdf job OCR');
    }

    public function markCompleted(int $jobId, string $pdfPath, int $fileSize): bool
    {
        $sql = "UPDATE {$this->table}
            SET pdf_path = '" . mysqli_real_escape_string($GLOBALS['db'], $pdfPath) . "',
                pdf_size = " . (int) $fileSize . ",
                status = 'completed', completed_ts = NOW()
            WHERE id = " . (int) $jobId;
        return (bool) db_query($sql, 'Could not mark image2pdf job completed');
    }

    public function markFailed(int $jobId, string $error): bool
    {
        $sql = "UPDATE {$this->table}
            SET status = 'failed',
                error_message = '" . mysqli_real_escape_string($GLOBALS['db'], $error) . "'
            WHERE id = " . (int) $jobId;
        return (bool) db_query($sql, 'Could not mark image2pdf job failed');
    }

    public function markAttached(int $jobId, int $attachmentId, string $sourceType, int $sourceId): bool
    {
        $sql = "UPDATE {$this->table}
            SET status = 'attached',
                attachment_id = " . (int) $attachmentId . ",
                attached_to_type = '" . mysqli_real_escape_string($GLOBALS['db'], $sourceType) . "',
                attached_to_id = " . (int) $sourceId . "
            WHERE id = " . (int) $jobId;
        return (bool) db_query($sql, 'Could not mark image2pdf job attached');
    }
}
