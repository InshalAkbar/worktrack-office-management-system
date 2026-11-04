{{-- Round photo, or coloured initials when the user has no photo. Use: @include('partials.avatar', ['user' => $u, 'size' => 36]) --}}
@php $size = $size ?? 36; @endphp
@if($user->photo_url)
    <img src="{{ $user->photo_url }}" alt="{{ $user->name }}" class="avatar" style="width:{{ $size }}px;height:{{ $size }}px">
@else
    <span class="avatar" style="width:{{ $size }}px;height:{{ $size }}px;font-size:{{ round($size * .38) }}px;background:hsl({{ ($user->id * 47) % 360 }},55%,42%)">{{ $user->initials }}</span>
@endif
