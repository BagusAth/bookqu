{{-- Opens a WhatsApp chat with BookQu. `message` is the text the visitor starts with. --}}
@props(['message' => 'Halo BookQu, saya ingin bertanya.'])

<a href="https://wa.me/{{ preg_replace('/\D/', '', (string) config('support.public_whatsapp')) }}?text={{ rawurlencode($message) }}" target="_blank" rel="noopener noreferrer" {{ $attributes }}>
    <x-owner.icon name="whatsapp" class="size-5" />{{ $slot->isEmpty() ? 'Tanya lewat WhatsApp' : $slot }}
</a>
