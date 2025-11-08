/**
 * Courses Table Fix - Standalone solution for DataTables column mismatch
 * This script should be included after the main courses.php DataTable initialization
 */

// Override the courses table initialization with a more robust version
$(document).ready(function() {
    // Wait a bit longer to ensure all DOM manipulation is complete
    setTimeout(function() {
        console.log('=== COURSES TABLE FIX ===');
        
        var table = $('#coursesTable');
        if (!table.length) {
            console.log('No courses table found, skipping fix');
            return;
        }
        
        // Destroy any existing DataTable instance
        if ($.fn.DataTable.isDataTable('#coursesTable')) {
            console.log('Destroying existing DataTable instance');
            table.DataTable().destroy();
        }
        
        // Clean up the table structure
        var thead = table.find('thead');
        var tbody = table.find('tbody');
        
        if (!thead.length || !tbody.length) {
            console.error('Table missing thead or tbody');
            return;
        }
        
        var headerCols = thead.find('tr:first th').length;
        console.log('Header columns:', headerCols);
        
        // Check and fix body rows
        var bodyRows = tbody.find('tr');
        var fixedRows = 0;
        
        bodyRows.each(function(index) {
            var row = $(this);
            var cells = row.find('td');
            var cellCount = cells.length;
            
            if (cellCount !== headerCols) {
                console.log('Fixing row ' + index + ': ' + cellCount + ' -> ' + headerCols + ' columns');
                
                if (cellCount < headerCols) {
                    // Add missing cells
                    for (var i = cellCount; i < headerCols; i++) {
                        row.append('<td></td>');
                    }
                } else if (cellCount > headerCols) {
                    // Remove extra cells
                    cells.slice(headerCols).remove();
                }
                fixedRows++;
            }
        });
        
        if (fixedRows > 0) {
            console.log('Fixed ' + fixedRows + ' rows');
        }
        
        // If no data rows exist, add a placeholder
        if (bodyRows.length === 0) {
            tbody.html('<tr><td colspan="' + headerCols + '" class="text-center text-muted">No lessons found yet.</td></tr>');
        }
        
        // Now initialize DataTable with clean structure
        try {
            table.DataTable({
                responsive: true,
                lengthMenu: [[10, 25, 50, -1], [10, 25, 50, "All"]],
                columnDefs: [
                    { orderable: false, targets: [0, 6] },
                    { searchable: false, targets: [0, 6] }
                ],
                order: [[ 1, "asc" ]],
                language: {
                    emptyTable: "No lessons found yet.",
                    zeroRecords: "No matching lessons found."
                },
                destroy: true,
                autoWidth: false,
                processing: false,
                serverSide: false
            });
            
            console.log('DataTable re-initialized successfully');
        } catch (error) {
            console.error('DataTable re-initialization failed:', error);
        }
        
        console.log('=== END COURSES TABLE FIX ===');
    }, 1000); // Wait 1 second to ensure everything is loaded
});