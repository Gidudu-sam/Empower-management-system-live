<?php
require_once CORE_PATH . '/Controller.php';
require_once APP_PATH . '/models/SavingsModel.php';

/**
 * ExportController — handles export of dashboard charts and data
 * to various formats (PDF, Excel, Word, CSV)
 */
class ExportController extends Controller
{
    /**
     * Export deposit analytics chart data
     */
    public function depositAnalytics(): void
    {
        Session::requireAuth();
        
        // Get parameters
        $months = (int)($_GET['months'] ?? 6);
        $format = $_GET['format'] ?? 'pdf';
        
        // Validate months
        if (!in_array($months, [3, 6, 12])) {
            $months = 6;
        }
        
        // Get data
        $savingsModel = new SavingsModel();
        $chartData = $savingsModel->monthlyDepositWithdrawalTrend($months);
        
        // Get chart image if provided (for PDF)
        $chartImage = $_POST['chart_image'] ?? null;
        
        // Export based on format
        switch ($format) {
            case 'excel':
                $this->exportToExcel($chartData, $months);
                break;
            case 'csv':
                $this->exportToCSV($chartData, $months);
                break;
            case 'pdf':
                $this->exportToPDF($chartData, $months, $chartImage);
                break;
            case 'word':
                $this->exportToWord($chartData, $months);
                break;
            default:
                $this->exportToPDF($chartData, $months, $chartImage);
        }
    }
    
    /**
     * Export to Excel format
     */
    private function exportToExcel(array $data, int $months): void
    {
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename="deposit_analytics_' . $months . 'months_' . date('Y-m-d') . '.xls"');
        header('Cache-Control: max-age=0');
        
        echo "<!DOCTYPE html><html><head><meta charset='utf-8'></head><body>";
        echo "<table border='1' cellpadding='5' cellspacing='0'>";
        echo "<tr><th colspan='4' style='background-color:#0d3b66;color:white;font-size:16px;padding:10px;'>";
        echo APP_NAME . " - Deposit Analytics Report ($months Months)</th></tr>";
        echo "<tr><th colspan='4'>Generated: " . date('l, d F Y H:i:s') . "</th></tr>";
        echo "<tr style='background-color:#f8f9fa;font-weight:bold;'>";
        echo "<th>Month</th><th>Deposits (UGX)</th><th>Withdrawals (UGX)</th><th>Growth (UGX)</th><th>Members Who Saved</th><th>New Members</th>";
        echo "</tr>";
        
        foreach ($data as $row) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($row['label'] ?? '') . "</td>";
            echo "<td style='text-align:right;'>" . number_format($row['deposits'] ?? 0, 2) . "</td>";
            echo "<td style='text-align:right;'>" . number_format($row['withdrawals'] ?? 0, 2) . "</td>";
            echo "<td style='text-align:right;'>" . number_format($row['growth'] ?? 0, 2) . "</td>";
            echo "<td style='text-align:center;'>" . number_format($row['members_saved'] ?? 0) . "</td>";
            echo "<td style='text-align:center;'>" . number_format($row['new_members'] ?? 0) . "</td>";
            echo "</tr>";
        }
        
        // Calculate totals
        $totalDeposits = array_sum(array_column($data, 'deposits'));
        $totalWithdrawals = array_sum(array_column($data, 'withdrawals'));
        $totalGrowth = array_sum(array_column($data, 'growth'));
        $totalMembersSaved = array_sum(array_column($data, 'members_saved'));
        $totalNewMembers = array_sum(array_column($data, 'new_members'));
        
        echo "<tr style='background-color:#e9ecef;font-weight:bold;'>";
        echo "<td>TOTAL</td>";
        echo "<td style='text-align:right;'>" . number_format($totalDeposits, 2) . "</td>";
        echo "<td style='text-align:right;'>" . number_format($totalWithdrawals, 2) . "</td>";
        echo "<td style='text-align:right;'>" . number_format($totalGrowth, 2) . "</td>";
        echo "<td style='text-align:center;'>" . number_format($totalMembersSaved) . "</td>";
        echo "<td style='text-align:center;'>" . number_format($totalNewMembers) . "</td>";
        echo "</tr>";
        
        echo "</table></body></html>";
        exit;
    }
    
    /**
     * Export to CSV format
     */
    private function exportToCSV(array $data, int $months): void
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="deposit_analytics_' . $months . 'months_' . date('Y-m-d') . '.csv"');
        header('Cache-Control: max-age=0');
        
        $output = fopen('php://output', 'w');
        
        // UTF-8 BOM for Excel compatibility
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
        
        // Header
        fputcsv($output, [APP_NAME . ' - Deposit Analytics Report (' . $months . ' Months)']);
        fputcsv($output, ['Generated: ' . date('l, d F Y H:i:s')]);
        fputcsv($output, ['']);
        fputcsv($output, ['Month', 'Deposits (UGX)', 'Withdrawals (UGX)', 'Growth (UGX)', 'Members Who Saved', 'New Members']);
        
        // Data
        foreach ($data as $row) {
            fputcsv($output, [
                $row['label'] ?? '',
                number_format($row['deposits'] ?? 0, 2),
                number_format($row['withdrawals'] ?? 0, 2),
                number_format($row['growth'] ?? 0, 2),
                $row['members_saved'] ?? 0,
                $row['new_members'] ?? 0
            ]);
        }
        
        // Totals
        $totalDeposits = array_sum(array_column($data, 'deposits'));
        $totalWithdrawals = array_sum(array_column($data, 'withdrawals'));
        $totalGrowth = array_sum(array_column($data, 'growth'));
        $totalMembersSaved = array_sum(array_column($data, 'members_saved'));
        $totalNewMembers = array_sum(array_column($data, 'new_members'));
        
        fputcsv($output, ['']);
        fputcsv($output, [
            'TOTAL',
            number_format($totalDeposits, 2),
            number_format($totalWithdrawals, 2),
            number_format($totalGrowth, 2),
            $totalMembersSaved,
            $totalNewMembers
        ]);
        
        fclose($output);
        exit;
    }
    
    /**
     * Export to PDF format (browser print-to-PDF)
     */
    private function exportToPDF(array $data, int $months, ?string $chartImage = null): void
    {
        // Output as printable HTML that user can save as PDF via browser
        $this->exportToPDFHTML($data, $months, $chartImage);
    }
    
    /**
     * Generate HTML for PDF export (opens in browser for print-to-PDF)
     */
    private function exportToPDFHTML(array $data, int $months, ?string $chartImage = null): void
    {
        header('Content-Type: text/html; charset=UTF-8');
        ?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Deposit Analytics Report - <?= htmlspecialchars(APP_NAME) ?></title>
    <style>
        @media print {
            .no-print { display: none; }
            body { margin: 0; }
            .page-break { page-break-after: always; }
        }
        @media screen {
            body { background: #f5f5f5; padding: 20px; }
            .print-container { 
                max-width: 1000px; 
                margin: 0 auto; 
                background: white; 
                padding: 40px; 
                box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            }
        }
        body { font-family: Arial, sans-serif; }
        .header { text-align: center; margin-bottom: 30px; }
        .header h1 { color: #0d3b66; margin-bottom: 5px; font-size: 28px; }
        .header h2 { color: #333; margin-bottom: 10px; font-size: 20px; }
        .header p { color: #666; margin: 5px 0; font-size: 14px; }
        .chart-container { text-align: center; margin: 30px 0; padding: 20px; background: #f8f9fa; border-radius: 8px; }
        .chart-container img { max-width: 100%; height: auto; border: 1px solid #ddd; border-radius: 4px; }
        .chart-title { font-weight: bold; margin-bottom: 15px; color: #0d3b66; font-size: 18px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; font-size: 13px; }
        th, td { padding: 12px; text-align: left; border: 1px solid #ddd; }
        th { background-color: #0d3b66; color: white; font-weight: bold; }
        tr:nth-child(even) { background-color: #f8f9fa; }
        .text-right { text-align: right; }
        .total-row { background-color: #e9ecef !important; font-weight: bold; }
        .footer { margin-top: 30px; padding-top: 20px; border-top: 2px solid #0d3b66; text-align: center; color: #666; font-size: 12px; }
        .print-btn {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 12px 24px;
            background: #0d3b66;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
            z-index: 1000;
        }
        .print-btn:hover { background: #094a7a; }
    </style>
    <script>
        window.onload = function() {
            // Auto-trigger print dialog after page loads
            setTimeout(function() {
                window.print();
            }, 500);
        };
        function printReport() {
            window.print();
        }
    </script>
</head>
<body>
    <button onclick="printReport()" class="print-btn no-print">
        <i class="bi bi-printer-fill"></i> Print / Save as PDF
    </button>
    
    <div class="print-container">
        <div class="header">
            <h1><?= htmlspecialchars(APP_NAME) ?></h1>
            <h2>Deposit Analytics Report</h2>
            <p><strong><?= $months ?> Months To Date</strong></p>
            <p>Generated: <?= date('l, d F Y H:i:s') ?></p>
            <p>Exported by: <?= htmlspecialchars(Session::get('user_name', 'User')) ?></p>
        </div>
        
        <?php if ($chartImage): ?>
        <div class="chart-container">
            <div class="chart-title">📊 Deposit Analytics Chart</div>
            <img src="<?= htmlspecialchars($chartImage) ?>" alt="Deposit Analytics Chart">
        </div>
        <?php endif; ?>
        
        <table>
            <thead>
                <tr>
                    <th>Month</th>
                    <th class="text-right">Deposits (UGX)</th>
                    <th class="text-right">Withdrawals (UGX)</th>
                    <th class="text-right">Growth (UGX)</th>
                    <th style="text-align:center;">Members Who Saved</th>
                    <th style="text-align:center;">New Members</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($data as $row): ?>
                <tr>
                    <td><?= htmlspecialchars($row['label'] ?? '') ?></td>
                    <td class="text-right">Shs <?= number_format($row['deposits'] ?? 0, 2) ?></td>
                    <td class="text-right">Shs <?= number_format($row['withdrawals'] ?? 0, 2) ?></td>
                    <td class="text-right">Shs <?= number_format($row['growth'] ?? 0, 2) ?></td>
                    <td style="text-align:center;"><?= number_format($row['members_saved'] ?? 0) ?></td>
                    <td style="text-align:center;"><?= number_format($row['new_members'] ?? 0) ?></td>
                </tr>
                <?php endforeach; ?>
                
                <?php
                $totalDeposits = array_sum(array_column($data, 'deposits'));
                $totalWithdrawals = array_sum(array_column($data, 'withdrawals'));
                $totalGrowth = end($data)['growth'] ?? 0; // Growth is cumulative, so take the last value
                $totalMembersSaved = array_sum(array_column($data, 'members_saved'));
                $totalNewMembers = array_sum(array_column($data, 'new_members'));
                ?>
                <tr class="total-row">
                    <td><strong>TOTAL</strong></td>
                    <td class="text-right"><strong>Shs <?= number_format($totalDeposits, 2) ?></strong></td>
                    <td class="text-right"><strong>Shs <?= number_format($totalWithdrawals, 2) ?></strong></td>
                    <td class="text-right"><strong>Shs <?= number_format($totalGrowth, 2) ?></strong></td>
                    <td style="text-align:center;"><strong><?= number_format($totalMembersSaved) ?></strong></td>
                    <td style="text-align:center;"><strong><?= number_format($totalNewMembers) ?></strong></td>
                </tr>
            </tbody>
        </table>
        
        <div class="footer">
            <p><strong>Summary</strong></p>
            <p>Total Deposits: Shs <?= number_format($totalDeposits, 2) ?></p>
            <p>Total Withdrawals: Shs <?= number_format($totalWithdrawals, 2) ?></p>
            <p>Cumulative Growth: Shs <?= number_format($totalGrowth, 2) ?></p>
            <br>
            <p>&copy; <?= date('Y') ?> <?= htmlspecialchars(APP_NAME) ?>. All rights reserved.</p>
            <p>This is a system-generated report.</p>
        </div>
    </div>
</body>
</html>
        <?php
        exit;
    }
    
    /**
     * Export to Word format (.doc)
     */
    private function exportToWord(array $data, int $months): void
    {
        header('Content-Type: application/vnd.ms-word');
        header('Content-Disposition: attachment; filename="deposit_analytics_' . $months . 'months_' . date('Y-m-d') . '.doc"');
        header('Cache-Control: max-age=0');
        
        ?>
<!DOCTYPE html>
<html xmlns:o='urn:schemas-microsoft-com:office:office' xmlns:w='urn:schemas-microsoft-com:office:word' xmlns='http://www.w3.org/TR/REC-html40'>
<head>
    <meta charset="UTF-8">
    <title>Deposit Analytics Report</title>
    <style>
        body { font-family: Calibri, Arial, sans-serif; margin: 40px; }
        .header { text-align: center; margin-bottom: 30px; }
        .header h1 { color: #0d3b66; font-size: 24pt; margin-bottom: 10px; }
        .header h2 { color: #333; font-size: 18pt; margin-bottom: 10px; }
        .header p { color: #666; font-size: 11pt; margin: 5px 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; font-size: 11pt; }
        th, td { padding: 10px; border: 1px solid #000; }
        th { background-color: #0d3b66; color: white; font-weight: bold; }
        .text-right { text-align: right; }
        .total-row { background-color: #d9d9d9; font-weight: bold; }
        .footer { margin-top: 40px; padding-top: 20px; border-top: 2px solid #0d3b66; text-align: center; color: #666; font-size: 10pt; }
    </style>
</head>
<body>
    <div class="header">
        <h1><?= htmlspecialchars(APP_NAME) ?></h1>
        <h2>Deposit Analytics Report</h2>
        <p><strong><?= $months ?> Months To Date</strong></p>
        <p>Generated: <?= date('l, d F Y H:i:s') ?></p>
        <p>Exported by: <?= htmlspecialchars(Session::get('user_name', 'User')) ?></p>
    </div>
    
    <table>
        <thead>
            <tr>
                <th>Month</th>
                <th class="text-right">Deposits (UGX)</th>
                <th class="text-right">Withdrawals (UGX)</th>
                <th class="text-right">Growth (UGX)</th>
                <th style="text-align:center;">Members Who Saved</th>
                <th style="text-align:center;">New Members</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($data as $row): ?>
            <tr>
                <td><?= htmlspecialchars($row['label'] ?? '') ?></td>
                <td class="text-right">Shs <?= number_format($row['deposits'] ?? 0, 2) ?></td>
                <td class="text-right">Shs <?= number_format($row['withdrawals'] ?? 0, 2) ?></td>
                <td class="text-right">Shs <?= number_format($row['growth'] ?? 0, 2) ?></td>
                <td style="text-align:center;"><?= number_format($row['members_saved'] ?? 0) ?></td>
                <td style="text-align:center;"><?= number_format($row['new_members'] ?? 0) ?></td>
            </tr>
            <?php endforeach; ?>
            
            <?php
            $totalDeposits = array_sum(array_column($data, 'deposits'));
            $totalWithdrawals = array_sum(array_column($data, 'withdrawals'));
            $totalGrowth = array_sum(array_column($data, 'growth'));
            $totalMembersSaved = array_sum(array_column($data, 'members_saved'));
            $totalNewMembers = array_sum(array_column($data, 'new_members'));
            ?>
            <tr class="total-row">
                <td><strong>TOTAL</strong></td>
                <td class="text-right"><strong>Shs <?= number_format($totalDeposits, 2) ?></strong></td>
                <td class="text-right"><strong>Shs <?= number_format($totalWithdrawals, 2) ?></strong></td>
                <td class="text-right"><strong>Shs <?= number_format($totalGrowth, 2) ?></strong></td>
                <td style="text-align:center;"><strong><?= number_format($totalMembersSaved) ?></strong></td>
                <td style="text-align:center;"><strong><?= number_format($totalNewMembers) ?></strong></td>
            </tr>
        </tbody>
    </table>
    
    <div class="footer">
        <p><strong>Summary:</strong></p>
        <p>Total Deposits: Shs <?= number_format($totalDeposits, 2) ?></p>
        <p>Total Withdrawals: Shs <?= number_format($totalWithdrawals, 2) ?></p>
        <p>Net Growth: Shs <?= number_format($totalGrowth, 2) ?></p>
        <br>
        <p>&copy; <?= date('Y') ?> <?= htmlspecialchars(APP_NAME) ?>. All rights reserved.</p>
        <p>This is a system-generated report.</p>
    </div>
</body>
</html>
        <?php
        exit;
    }
}
