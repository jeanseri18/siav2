{{-- Cachet rouge « SIA / BON POUR ACCORD DG / Date: », calqué sur le tampon physique. --}}
@php
    $dateCachet = trim((string) ($dateCachet ?? ''));
@endphp
<div style="width: 214px; border: 2px solid #c8102e; color: #c8102e; font-family: DejaVu Sans, sans-serif; line-height: 1;">
    <div style="border-bottom: 2px solid #c8102e; text-align: center; padding: 7px 8px 6px;">
        <div style="font-size: 16px; font-weight: bold; letter-spacing: 2px; color: #c8102e; line-height: 1;">SIA</div>
        <div style="font-size: 11px; font-weight: bold; letter-spacing: 0.2px; color: #c8102e; line-height: 1.15; margin-top: 4px;">BON POUR ACCORD DG</div>
    </div>
    <div style="text-align: left; font-size: 12px; font-weight: bold; color: #c8102e; padding: 6px 8px 7px; line-height: 1;">Date:{{ $dateCachet !== '' ? ' '.$dateCachet : '' }}</div>
</div>
