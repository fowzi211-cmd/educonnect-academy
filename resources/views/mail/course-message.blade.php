<!DOCTYPE html>
<html dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}" lang="{{ app()->getLocale() }}">
<body style="font-family: 'Times New Roman', serif; font-size: 17px; line-height: 1.8; color: #000;">
    <p>{{ __('Hello :name,', ['name' => $studentName]) }}</p>
    <div>{!! nl2br(e($body)) !!}</div>
    <p style="margin-top: 24px;">{{ $senderName }}<br>{{ $courseTitle }} — {{ $centerName ?? \App\Models\Setting::get('branding.platform_name', config('app.name')) }}</p>
</body>
</html>
