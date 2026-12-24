{{-- Plain, table-free HTML email: one row per submitted field. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
  <meta charset="UTF-8">
  <title>{{ $form->title }}</title>
</head>
<body style="margin:0;padding:0;background-color:#f5f5f4;font-family:Arial,Helvetica,sans-serif;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f5f5f4;padding:24px;">
    <tr>
      <td align="center">
        <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background-color:#ffffff;border-radius:8px;overflow:hidden;">
          <tr>
            <td style="padding:24px 32px;background-color:#171717;color:#ffffff;">
              <h1 style="margin:0;font-size:18px;font-weight:600;">{{ $form->title }}</h1>
            </td>
          </tr>
          <tr>
            <td style="padding:24px 32px;">
              @foreach ($form->fieldRows as $field)
                <div style="margin-bottom:16px;">
                  <p style="margin:0 0 2px;font-size:12px;font-weight:600;color:#78716c;text-transform:uppercase;letter-spacing:0.05em;">{{ $field->label }}</p>
                  @php
                    $value = $submission->data[$field->name] ?? null;
                  @endphp
                  @if ($field->type === 'file' && is_string($value) && $value !== '')
                    <p style="margin:0;font-size:14px;color:#171717;">{{ basename($value) }}</p>
                  @elseif ($value !== null && $value !== '')
                    <p style="margin:0;font-size:14px;color:#171717;">{{ is_array($value) ? implode(', ', $value) : $value }}</p>
                  @else
                    <p style="margin:0;font-size:14px;color:#a8a29e;">—</p>
                  @endif
                </div>
              @endforeach

              <hr style="border:none;border-top:1px solid #e7e5e4;margin:8px 0 16px;">
              <div style="display:flex;justify-content:space-between;font-size:12px;color:#78716c;">
                <span>{{ $submission->created_at->format('d/m/Y H:i') }}</span>
                <span>{{ $submission->ip ?? '' }}</span>
              </div>
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>