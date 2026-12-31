@extends('layouts.portal')

@section('title', ($siteSettings['site_name'] ?? 'AD Teotônio Vilela').' — Portal Oficial')

@section('content')
<div class="mx-auto max-w-6xl px-4 sm:px-6 pt-5 space-y-9 sm:space-y-10">
    {{-- Bloco 1: Hero Slider Editorial --}}
    <x-portal.sections.hero :hero-banners="$heroBanners" :hero-posts="$heroPosts" />

    {{-- Bloco 2: Últimas Notícias (1+4 Assimétrica) + TV AD + Palavra do Pastor / Campanha --}}
    <x-portal.sections.news-and-sidebar
        :featured-news="$featuredNews"
        :secondary-news="$secondaryNews"
        :featured-video="$featuredVideo"
        :sidebar-banner="$sidebarBanner"
        :fallback-article="$articles->first()"
    />

    {{-- Bloco 3: Faixa de Contribuição (Contas Bancárias & PIX) --}}
    <x-portal.sections.donations-bar :donation-accounts="$donationAccounts" />

    {{-- Bloco 4: Próximos Eventos (badge DIA/MÊS) + Missões --}}
    <x-portal.sections.events-and-missions :upcoming-events="$upcomingEvents" :missions="$missions" />

    {{-- Bloco 5: Faixa Compacta de Congregações --}}
    <x-portal.sections.congregations-strip
        :congregations-count="$congregationsCount"
        :neighborhoods="$neighborhoods"
        :show="(bool) ($settings['home_show_congregations'] ?? true)"
    />

    {{-- Bloco 6: Carrossel Condicional de Artigos --}}
    <x-portal.sections.articles-carousel :articles="$articles" />
</div>
@endsection
