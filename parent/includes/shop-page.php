<?php
// Shared by the store pages of the parent portal: Store, My basket and My orders.
require_once __DIR__ . '/../../includes/ui.php';
require_once __DIR__ . '/../../includes/shop-basket.php';
require_once __DIR__ . '/../../includes/small-picture.php';

function shop_money(float $v): string
{
    return '₦' . number_format($v, fmod($v, 1) ? 2 : 0);
}

/** The picture of a product, or a plain bag. */
function shop_page_picture(?string $image, array $SCH, bool $lazy = true): string
{
    $url = shop_picture_small($image, school_upload_url($SCH, ''));
    return '<span class="shop-pic"><i class="fe fe-shopping-bag" aria-hidden="true"></i>'
        . ($url !== '' ? '<img src="' . ui_e($url) . '" alt=""' . ($lazy ? ' loading="lazy"' : '') . ' decoding="async" onerror="this.remove()">' : '') . '</span>';
}

/** A message kept for the next page: ['ok' => bool, 'text' => string, 'pay' => bool]. */
function shop_flash(?bool $ok = null, string $text = '', bool $pay = false): ?array
{
    if ($ok !== null) {
        return $_SESSION['shop_flash'] = ['ok' => $ok, 'text' => $text, 'pay' => $pay];
    }
    $f = $_SESSION['shop_flash'] ?? null;
    unset($_SESSION['shop_flash']);
    return $f;
}

function shop_flash_html(?array $f, array $SCH = []): string
{
    return !$f ? '' : '<div class="alert alert-' . ($f['ok'] ? 'success' : 'warning') . '" role="' . ($f['ok'] ? 'status' : 'alert') . '">' . ui_e($f['text'])
        . ($f['pay'] && $SCH ? ' Please pay to ' . ui_e($SCH['bank_sentence']) . '.' : '') . '</div>';
}

function shop_csrf(): string
{
    return '<input type="hidden" name="csrf_token" value="' . ui_e($_SESSION['csrf_token'] ?? '') . '">';
}

/** Was this form sent from our own page? */
function shop_token_ok(): bool
{
    return hash_equals((string) ($_SESSION['csrf_token'] ?? ''), is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '');
}

function shop_page_css(): string
{
    return '<style>
.shop-pic{position:relative;flex:none;display:flex;align-items:center;justify-content:center;width:64px;height:64px;overflow:hidden;border-radius:var(--r-md);background:var(--surface-2);color:var(--text-3);font-size:24px}
.shop-pic img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
.shop-kinds{flex-wrap:nowrap;overflow-x:auto;margin:0 -1rem 1rem;padding:2px 1rem;scrollbar-width:none}.shop-kinds::-webkit-scrollbar{display:none}
.shop-kinds .chip{flex:none;min-height:44px;padding:.25rem 1rem;font:inherit;font-weight:500}
.shop-list{display:grid;gap:1rem;grid-template-columns:repeat(auto-fill,minmax(min(100%,17rem),1fr));margin-bottom:1.5rem}
.shop-thing{display:flex;flex-direction:column;border:1px solid var(--border);border-radius:var(--r-lg);background:var(--surface);overflow:hidden}
.shop-thing[hidden]{display:none}
.shop-thing .shop-pic{width:100%;height:auto;aspect-ratio:4/3;border-radius:0;font-size:40px}
.shop-text{flex:1;display:flex;flex-direction:column;gap:.25rem;padding:1rem}
.shop-text h2{margin:0;font-size:1rem}.shop-text p{margin:0;color:var(--text-2);font-size:.875rem}
.shop-price{display:flex;flex-wrap:wrap;align-items:baseline;justify-content:space-between;gap:0 .75rem;margin-top:.25rem}.shop-price strong{font-size:1.125rem}.shop-price small{color:var(--text-2)}
.shop-add{margin-top:auto;padding-top:.75rem}
.shop-sizes{display:flex;flex-wrap:wrap;gap:.5rem;margin:0 0 .75rem;padding:0;border:0;min-width:0}.shop-sizes legend{width:auto;margin:0 0 .375rem;font-size:.875rem;font-weight:500}
.shop-sizes label{position:relative;margin:0}
.shop-sizes input{position:absolute;opacity:0;inset:0;width:100%;height:100%;margin:0;cursor:pointer}
.shop-sizes span{display:flex;flex-direction:column;align-items:center;justify-content:center;min-width:48px;min-height:44px;padding:.125rem .75rem;border:1px solid var(--border-2);border-radius:var(--r-md);background:var(--surface);color:var(--text);font-size:.875rem;font-weight:500;line-height:1.2}
.shop-sizes span small{color:var(--text-2);font-weight:400}
.shop-sizes input:checked+span{border-color:var(--accent);box-shadow:inset 0 0 0 1px var(--accent);background:var(--accent-subtle-2);color:var(--accent-text)}
.shop-sizes input:focus-visible+span{outline:2px solid var(--accent);outline-offset:2px}
.shop-sizes input:disabled{cursor:default}.shop-sizes input:disabled+span{color:var(--text-3);background:var(--surface-2);text-decoration:line-through}.shop-sizes input:disabled+span small{text-decoration:none;display:inline-block}
.shop-bar{position:sticky;bottom:1rem;z-index:6;display:flex;align-items:center;gap:1rem;padding:.75rem 1rem;border:1px solid var(--border-2);border-radius:var(--r-lg);background:var(--surface);box-shadow:0 8px 24px rgba(0,0,0,.16)}
.shop-bar[hidden]{display:none}.shop-bar>span{flex:1;min-width:0;line-height:1.35}.shop-bar strong,.shop-bar small{display:block}.shop-bar small{color:var(--text-2)}
.shop-line{align-items:flex-start!important;flex-wrap:wrap}.shop-line .row-main strong{overflow-wrap:anywhere}
.shop-many{display:flex;align-items:center;gap:.5rem;margin:0}.shop-many input{width:3.75rem;height:44px;padding:0 .25rem;text-align:center}
.shop-many .btn{width:44px;height:44px;padding:0;display:inline-flex;align-items:center;justify-content:center;font-size:1.25rem;line-height:1}
.shop-side{display:flex;flex:1 1 100%;align-items:center;justify-content:space-between;gap:.5rem .25rem;padding-left:80px}
.shop-side .btn-link{min-height:44px;padding:0 0 0 .75rem}
.shop-many .btn:disabled{background:var(--surface-2);border-color:var(--border);color:var(--text-3)}
.shop-wrong{flex:1 1 100%;padding-left:80px;color:var(--bad-text);font-size:.875rem;font-weight:500}
.shop-total{display:flex;justify-content:space-between;gap:1rem;padding:1rem var(--shop-in,1.5rem);border-top:1px solid var(--border);font-size:1.125rem;font-weight:600}
.shop-order .block-head h2{font-variant-numeric:tabular-nums}
.shop-order.is-off{background:var(--surface-2)}.shop-order.is-off .rows{color:var(--text-2)}
.shop-marks{display:flex;flex-wrap:wrap;gap:.375rem}
@media(min-width:768px){.shop-side{flex:none;padding-left:0}.shop-line{flex-wrap:nowrap}.shop-line.is-wrong{flex-wrap:wrap}.shop-many input{width:5rem}.shop-kinds{flex-wrap:wrap;margin:0 0 1rem;padding:0}}
@media(max-width:767.98px){.shop-bar{bottom:calc(var(--tabbar-h) + var(--safe-b,0px) + .5rem)}
.shop-total{--shop-in:1rem}.shop-thing{flex-direction:row}.shop-thing .shop-pic{width:104px;height:104px;aspect-ratio:auto;margin:1rem 0 0 1rem;border-radius:var(--r-md)}.shop-list{gap:.75rem}}
</style>';
}
