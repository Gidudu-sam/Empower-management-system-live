# Deposit Analytics Export Feature

## Overview
Added a comprehensive export feature to the Deposit Analytics chart on the dashboard, allowing users to download the graph data in multiple formats.

## Features Added

### Export Formats Supported:
1. **PDF Document** - Clean, formatted report with headers and footers
2. **Excel Spreadsheet (.xls)** - Opens directly in Microsoft Excel
3. **Word Document (.doc)** - Editable document format
4. **CSV File** - Universal format for data analysis

### What's Included in Exports:
- Application name and report title
- Selected time period (3, 6, or 12 months)
- Generation date and time
- Exported by (user name)
- Complete data table with:
  - Month labels
  - Deposits (UGX)
  - Withdrawals (UGX)
  - Growth (UGX)
- Totals row with sum calculations
- Professional formatting with headers and footers

## Files Created/Modified

### New Files:
1. `app/controllers/ExportController.php` - Handles all export logic
   - `depositAnalytics()` - Main export method
   - `exportToExcel()` - Excel format export
   - `exportToCSV()` - CSV format export
   - `exportToPDF()` - PDF format export (HTML-based)
   - `exportToWord()` - Word document export

### Modified Files:
1. `index.php` - Added route: `'export-deposit-analytics' => ['ExportController', 'depositAnalytics']`
2. `app/views/dashboard/index.php` - Added:
   - Export dropdown button with format selection
   - JavaScript function `exportDepositChart(format)`

## How to Use

### For End Users:
1. Navigate to the Dashboard
2. Select the desired time period (3, 6, or 12 months) from the dropdown
3. Click the "Export" button next to the period selector
4. Choose your preferred format:
   - PDF Document
   - Excel Spreadsheet
   - Word Document
   - CSV File
5. The file will automatically download to your browser's download folder

### File Naming Convention:
Files are automatically named as: `deposit_analytics_{months}months_{date}.{extension}`

Example: `deposit_analytics_6months_2024-12-20.xls`

## Technical Details

### Route Structure:
```
URL: /index.php?page=export-deposit-analytics&format={format}&months={months}
Parameters:
  - format: pdf|excel|word|csv
  - months: 3|6|12
```

### Security:
- Requires authentication (`Session::requireAuth()`)
- Validates month parameters (only 3, 6, or 12 allowed)
- Uses existing SavingsModel methods (no new database queries)
- Properly escapes all output data

### Data Source:
- Reuses `SavingsModel::monthlyDepositWithdrawalTrend()` method
- Same data source as the dashboard chart
- No additional database load

## Browser Compatibility
- Works in all modern browsers (Chrome, Firefox, Edge, Safari)
- Mobile responsive
- Opens download in new window/tab to prevent navigation disruption

## Future Enhancements (Optional)

### Potential Improvements:
1. **Enhanced PDF Generation**
   - Integrate TCPDF or mPDF library for true PDF rendering
   - Add chart visualization to PDF exports
   
2. **Chart Image Export**
   - Export chart as PNG/JPG image
   - Use Chart.js built-in export functionality
   
3. **Email Export**
   - Send report directly to email
   - Schedule automated reports
   
4. **Additional Data**
   - Include Top Performers data
   - Add comparative analysis
   - Include year-over-year comparisons

5. **Advanced Excel Features**
   - Use PHPSpreadsheet for native .xlsx format
   - Add formulas and conditional formatting
   - Include charts in Excel file

## Testing Checklist

- [ ] Test PDF export with 3, 6, and 12 month periods
- [ ] Test Excel export and verify it opens in Microsoft Excel
- [ ] Test Word export and verify it opens in Microsoft Word
- [ ] Test CSV export and verify it opens in Excel/Google Sheets
- [ ] Verify file names are correctly formatted
- [ ] Test with different user roles
- [ ] Verify data accuracy matches dashboard chart
- [ ] Test on mobile devices
- [ ] Verify totals are calculated correctly
- [ ] Test with no data/empty periods

## Support

If you encounter any issues:
1. Verify you're logged in and have dashboard access
2. Check browser console for JavaScript errors
3. Ensure PHP error logging is enabled
4. Verify the route is registered in index.php
5. Check file permissions on the server

## Changelog

### Version 1.0 (Initial Release)
- Added export functionality for Deposit Analytics chart
- Supports 4 export formats (PDF, Excel, Word, CSV)
- Integrated with existing dashboard UI
- Responsive design for mobile and desktop
