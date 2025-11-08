/**
 * Debug DataTables Issues
 * This script helps identify common DataTables problems
 */

function debugDataTable(tableSelector = '#dataTable-1') {
  $(document).ready(function() {
    // Only show debug info in development mode or when debug parameter is present
    var isDebugMode = window.location.hostname === 'localhost' || 
                      window.location.hostname === '127.0.0.1' ||
                      window.location.search.includes('debug=1');
    
    if (!isDebugMode) return;
    
    console.log('=== DataTables Debug Info ===');
    
    var table = $(tableSelector);
    console.log('Table exists:', table.length > 0);
    
    if (table.length === 0) {
      console.log('❌ Table not found:', tableSelector);
      return;
    }
    
    var thead = table.find('thead tr th');
    var tbody = table.find('tbody tr');
    
    console.log('Header columns:', thead.length);
    console.log('Data rows:', tbody.length);
    
    if (thead.length === 0) {
      console.log('❌ No header found');
      return;
    }
    
    if (tbody.length === 0) {
      console.log('⚠️ No data rows found');
      return;
    }
    
    // Check each row for column count consistency
    var headerCols = thead.length;
    var issues = [];
    
    tbody.each(function(index) {
      var row = $(this);
      var cells = row.find('td');
      var cellCount = cells.length;
      
      console.log(`Row ${index + 1}: ${cellCount} cells`);
      
      if (cellCount !== headerCols) {
        issues.push({
          rowIndex: index + 1,
          expected: headerCols,
          actual: cellCount,
          row: row
        });
      }
      
      // Check for empty or malformed cells
      cells.each(function(cellIndex) {
        var cell = $(this);
        if (cell.html().trim() === '') {
          console.log(`⚠️ Empty cell at row ${index + 1}, column ${cellIndex + 1}`);
        }
      });
    });
    
    if (issues.length > 0) {
      console.log('❌ Column count issues found:');
      issues.forEach(function(issue) {
        console.log(`Row ${issue.rowIndex}: Expected ${issue.expected} columns, found ${issue.actual}`);
        console.log('Problematic row:', issue.row[0]);
      });
    } else {
      console.log('✅ All rows have consistent column counts');
    }
    
    console.log('=== End Debug Info ===');
  });
}

// Manual debug only - call debugDataTable('#dataTable-1') in console if needed
// Auto-debug disabled to prevent console spam