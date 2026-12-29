<?php
// The "Sizes or kinds" part of the windows New product and Edit Product (products.php). Without a line the product has one stock, as always.
require_once __DIR__ . '/../../includes/shop-sizes.php';

/** $kind: 'add' or 'edit', the start of the names in that window. */
function shop_sizes_form(string $kind): string
{
    return '<div class="form-group size-part" data-stock="#' . $kind . '-product-quantity">
      <input type="hidden" name="sizes_sent" value="1"><input type="hidden" name="sizes_seen" value="">
      <strong class="d-block">Sizes or kinds</strong>
      <small class="form-text text-muted mt-0 mb-2">Only if parents must choose one, like "Size 8" or "Red house". Each has its own stock. The price is the same for all.</small>
      <div class="size-lines"></div>
      <button type="button" class="btn btn-secondary btn-sm size-add"><span class="fe fe-plus fe-16 mr-1" aria-hidden="true"></span>Add a size</button>
    </div>';
}

/** Goes inside a script of the page. */
function shop_sizes_js(): string
{
    return <<<'JS'
// Sizes: each line has a name and its stock. While there are lines, the box Stock shows their sum and is locked.
    var sizeNo = 0;
    function shopSizeLine(part, z) {
      var n = ++sizeNo, line = $('<div class="form-row align-items-end mb-2 size-line"><input type="hidden" name="size_id[]"><input type="hidden" name="size_was[]">'
        + '<div class="col"><label class="small mb-1" for="sizeName' + n + '">Name</label><input class="form-control" name="size_name[]" id="sizeName' + n + '" maxlength="40" placeholder="Size 8"></div>'
        + '<div class="col-3"><label class="small mb-1" for="sizeStock' + n + '">Stock</label><input class="form-control" type="number" min="0" step="1" inputmode="numeric" name="size_stock[]" id="sizeStock' + n + '"></div>'
        + '<div class="col-auto"><button type="button" class="btn btn-link px-2 size-gone" style="min-height:44px">Remove</button></div></div>');
      line.find('[name="size_id[]"]').val(z ? z.id : '');
      line.find('[name="size_was[]"]').val(z ? z.quantity : '');
      line.find('[name="size_name[]"]').val(z ? z.label : '');
      line.find('[name="size_stock[]"]').val(z ? z.quantity : '');
      part.find('.size-lines').append(line);
      return line;
    }
    function shopSizesSum(part) {
      var stock = $(part.data('stock')), lines = part.find('.size-line'), sum = 0;
      lines.find('[name="size_stock[]"]').each(function () { sum += Math.max(0, parseInt(this.value, 10) || 0); });
      if (lines.length) {
        if (!stock.prop('readonly')) stock.data('typed', stock.val());
        stock.val(sum).prop('readonly', true);
      } else if (stock.prop('readonly')) {
        stock.val(stock.data('typed')).prop('readonly', false);
      }
    }
    /** The sizes of the product that is opened for editing. */
    function shopSizesFill(sizes) {
      var part = $('#editProductForm .size-part');
      $('#edit-product-quantity').prop('readonly', false);
      part.find('.size-lines').empty();
      part.find('[name="sizes_seen"]').val(sizes.map(function (z) { return z.id; }).join(','));
      sizes.forEach(function (z) { shopSizeLine(part, z); });
      shopSizesSum(part);
    }
    $(document).on('click', '.size-add', function () {
      var part = $(this).closest('.size-part');
      shopSizeLine(part).find('[name="size_name[]"]').trigger('focus');
      shopSizesSum(part);
    });
    $(document).on('click', '.size-gone', function () {
      var part = $(this).closest('.size-part'), line = $(this).closest('.size-line'), left = +line.find('[name="size_stock[]"]').val() || 0;
      if (left > 0 && line.find('[name="size_id[]"]').val() && !confirm('Take ' + line.find('[name="size_name[]"]').val() + ' off the list? Its ' + left + ' in stock are no longer counted.')) return;
      line.remove();
      shopSizesSum(part);
    });
    $(document).on('input', '[name="size_stock[]"]', function () { shopSizesSum($(this).closest('.size-part')); });
JS;
}
