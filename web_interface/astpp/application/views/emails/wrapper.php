<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$escape = function ($value) { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); };
?>
<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?php echo $escape($subject); ?></title></head>
<body style="margin:0;background:#f6f7f9;color:#20242d;font-family:Arial,Helvetica,sans-serif">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0"><tr><td align="center" style="padding:24px 12px">
<table role="presentation" width="600" cellspacing="0" cellpadding="0" style="width:100%;max-width:600px;background:#fff;border:1px solid #e4e7ec;border-radius:8px">
<tr><td style="padding:24px;border-bottom:1px solid #e4e7ec">
<?php if ($logo_cid !== ''): ?>
<img src="cid:<?php echo $escape($logo_cid); ?>" alt="<?php echo $escape($company_name); ?>" width="148" style="display:block;max-width:148px;max-height:56px;width:auto;height:auto;margin-bottom:12px;border:0">
<?php else: ?>
<?php echo $escape($company_name); ?>
<?php endif; ?>
</td></tr>
<tr><td style="padding:24px;overflow-wrap:anywhere;word-break:break-word"><h1 style="margin:0 0 20px;font-size:22px;line-height:1.35;color:#173c56"><?php echo $escape($subject); ?></h1><div style="font-size:14px;line-height:1.7"><?php echo $body; ?></div></td></tr>
<tr><td style="padding:20px 24px;background:#f8f9fb;border-top:1px solid #e4e7ec;font-size:12px;line-height:1.7;color:#697180;overflow-wrap:anywhere">
<?php if ($contact_email !== ''): ?><a href="mailto:<?php echo $escape($contact_email); ?>" style="color:#173c56;text-decoration:underline"><?php echo $escape($contact_email); ?></a><?php endif; ?>
</td></tr>
</table></td></tr></table>
</body></html>
