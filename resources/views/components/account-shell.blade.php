@props([
    'active' => '',
    'unreadCount' => null,
])

<section {{ $attributes->class('usr-account-page min-h-[calc(100vh-64px)] bg-surface text-[#303030] py-10 pb-16 max-[860px]:pt-[calc(max(24px,env(safe-area-inset-top,0px))+64px)] max-[860px]:pb-12 max-[560px]:pb-10') }}>
    <div class="container grid grid-cols-[minmax(220px,248px)_minmax(0,1fr)] max-[860px]:grid-cols-[minmax(0,1fr)] gap-[clamp(20px,3vw,32px)] max-[860px]:gap-4 items-start">
        @include('user.profile._sidebar', array_filter([
            'active' => $active,
            'unreadCount' => $unreadCount,
        ], fn ($v) => $v !== null))

        <div class="flex flex-col min-w-0 gap-6 max-[560px]:gap-5">
            {{ $slot }}
        </div>
    </div>
</section>
