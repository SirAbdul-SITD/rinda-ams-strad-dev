/**
 * Safe DataTables Initialization
 * Prevents the "_DT_CellIndex" error by ensuring proper table structure before initialization
 */

function initializeDataTable(tableSelector, options = {}) {
  $(document).ready(function() {
    var table = $(tableSelector);
    
    // Check if table exists
    if (!table.length) {
      // Only log in debug mode
      var isDebugMode = window.location.hostname === 'localhost' || 
                        window.location.hostname === '127.0.0.1' ||
                        window.location.search.includes('debug=1');
      if (isDebugMode) {
        console.warn('DataTables: Table not found:', tableSelector);
      }
      return;
    }
    
    // Check if table has proper structure
    var thead = table.find('thead tr th');
    var tbody = table.find('tbody tr');
    
    if (thead.length === 0) {
      console.warn('DataTables: No header found in table:', tableSelector);
      return;
    }
    
    if (tbody.length === 0) {
      console.warn('DataTables: No data rows found in table:', tableSelector);
      return;
    }
    
    // Validate that all rows have the same number of columns as header
    var headerCols = thead.length;
    var invalidRows = [];
    
    tbody.each(function(index) {
      var rowCols = $(this).find('td').length;
      if (rowCols !== headerCols) {
        invalidRows.push({
          index: index,
          expected: headerCols,
          actual: rowCols
        });
      }
    });
    
    if (invalidRows.length > 0) {
      // Only log in debug mode
      var isDebugMode = window.location.hostname === 'localhost' || 
                        window.location.hostname === '127.0.0.1' ||
                        window.location.search.includes('debug=1');
      if (isDebugMode) {
        console.error('DataTables: Column count mismatch in table:', tableSelector, invalidRows);
      }
      return;
    }
    
    // Default options
    var defaultOptions = {
      autoWidth: true,
      "lengthMenu": [
        [16, 32, 64, -1],
        [16, 32, 64, "All"]
      ],
      "destroy": true, // Allow re-initialization
      "columnDefs": [
        { "orderable": false, "targets": -1 } // Disable sorting on last column by default
      ]
    };
    
    // Merge with custom options
    var finalOptions = $.extend(true, {}, defaultOptions, options);
    
    try {
      table.DataTable(finalOptions);
    } catch (error) {
      // Only log in debug mode
      var isDebugMode = window.location.hostname === 'localhost' || 
                        window.location.hostname === '127.0.0.1' ||
                        window.location.search.includes('debug=1');
      if (isDebugMode) {
        console.error('DataTables initialization error for', tableSelector, ':', error);
      }
    }
  });
}

// Initialize common DataTable with default settings
function initializeDefaultDataTable(tableSelector = '#dataTable-1') {
  initializeDataTable(tableSelector);
}