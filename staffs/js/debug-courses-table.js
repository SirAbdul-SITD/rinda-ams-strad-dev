/**
 * Debug script for courses table column mismatch
 */
$(document).ready(function() {
    console.log('=== COURSES TABLE DEBUG ===');
    
    var table = $('#coursesTable');
    if (!table.length) {
        console.error('Table #coursesTable not found!');
        return;
    }
    
    console.log('Table found:', table);
    
    // Check header structure
    var headerRows = table.find('thead tr');
    console.log('Header rows found:', headerRows.length);
    
    headerRows.each(function(index) {
        var headers = $(this).find('th');
        console.log('Header row ' + index + ' has ' + headers.length + ' columns:');
        headers.each(function(colIndex) {
            console.log('  Column ' + colIndex + ': "' + $(this).text().trim() + '"');
        });
    });
    
    // Check body structure
    var bodyRows = table.find('tbody tr');
    console.log('Body rows found:', bodyRows.length);
    
    var headerColCount = table.find('thead tr:first th').length;
    console.log('Expected columns per row:', headerColCount);
    
    var mismatchedRows = [];
    
    bodyRows.each(function(index) {
        var cells = $(this).find('td');
        var cellCount = cells.length;
        
        if (cellCount !== headerColCount) {
            mismatchedRows.push({
                rowIndex: index,
                expected: headerColCount,
                actual: cellCount,
                row: this
            });
            console.error('Row ' + index + ' has ' + cellCount + ' columns, expected ' + headerColCount);
            console.log('Row HTML:', $(this)[0].outerHTML);
        } else {
            console.log('Row ' + index + ' OK: ' + cellCount + ' columns');
        }
    });
    
    if (mismatchedRows.length > 0) {
        console.error('Found ' + mismatchedRows.length + ' mismatched rows:', mismatchedRows);
        
        // Try to fix the mismatched rows by adding empty cells
        mismatchedRows.forEach(function(mismatch) {
            var row = $(mismatch.row);
            var cellsNeeded = mismatch.expected - mismatch.actual;
            
            if (cellsNeeded > 0) {
                console.log('Adding ' + cellsNeeded + ' empty cells to row ' + mismatch.rowIndex);
                for (var i = 0; i < cellsNeeded; i++) {
                    row.append('<td></td>');
                }
            } else if (cellsNeeded < 0) {
                console.log('Removing ' + Math.abs(cellsNeeded) + ' extra cells from row ' + mismatch.rowIndex);
                row.find('td').slice(mismatch.expected).remove();
            }
        });
        
        console.log('Attempting to reinitialize DataTable after fixes...');
        
        // Destroy existing DataTable if it exists
        if ($.fn.DataTable.isDataTable('#coursesTable')) {
            table.DataTable().destroy();
        }
        
        // Reinitialize with the corrected structure
        setTimeout(function() {
            initializeDataTable('#coursesTable', {
                responsive: true,
                "lengthMenu": [
                    [10, 25, 50, -1],
                    [10, 25, 50, "All"]
                ],
                "columnDefs": [
                    { "orderable": false, "targets": [0, 6] },
                    { "searchable": false, "targets": [0, 6] }
                ],
                "order": [[ 1, "asc" ]],
                "language": {
                    "emptyTable": "No lessons found yet.",
                    "zeroRecords": "No matching lessons found."
                }
            });
        }, 100);
        
    } else {
        console.log('All rows have correct column count. Proceeding with normal DataTable initialization.');
    }
    
    console.log('=== END COURSES TABLE DEBUG ===');
});