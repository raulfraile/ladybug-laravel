<h1>{{ $user->name }}</h1>
{{ $user->id }}
{{ $user->id }}

{{-- @ld($user) --}}
@verbatim
    @ld($verbatim)
@endverbatim
@@ld($escaped)
@if (true)
    @ld($user->name, 5)
@endif
<p>@ld($user)</p>
