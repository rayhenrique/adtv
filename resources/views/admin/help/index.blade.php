@extends('layouts.admin')

@section('title', 'Central de Ajuda & Manual')
@section('page_title', 'Central de Ajuda & Manual')

@section('content')
<div
    x-data="{
        tab: @js($defaultTab),
        search: '',
        matches(text) {
            const q = this.search.trim().toLowerCase();
            if (q === '') return true;
            return text.toLowerCase().includes(q);
        }
    }"
    class="max-w-5xl space-y-6"
>
    {{-- Cabeçalho & Busca Instantânea --}}
    <div class="rounded-lg border border-slate-200 bg-white p-5">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="font-display text-lg font-bold text-ink-900">Manual do Painel — AD Teotônio Vilela</h2>
                    <x-ui.badge color="blue">v{{ $currentVersion }}</x-ui.badge>
                </div>
                <p class="mt-1 text-xs text-ink-600">
                    Seu perfil atual: <strong class="text-ink-900">{{ $user->role->label() }}</strong>. Escolha seu guia abaixo ou pesquise por qualquer assunto do dia a dia da redação.
                </p>
            </div>

            <div class="relative w-full md:w-72">
                <x-ui.icon name="search" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-ink-400" />
                <input
                    x-model="search"
                    type="search"
                    placeholder="Buscar no manual (ex.: devolvido, galeria, PIX)..."
                    aria-label="Buscar tópicos na Central de Ajuda"
                    class="h-9 w-full rounded-md border border-slate-300 bg-surface-subtle pl-9 pr-3 text-sm text-ink-900 placeholder:text-ink-400 focus:border-brand-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-600/15"
                >
            </div>
        </div>

        {{-- Navegação por Abas --}}
        <div class="mt-5 flex flex-wrap gap-1.5 border-t border-slate-100 pt-4" role="tablist">
            @php
                $tabs = [
                    'correspondente' => ['label' => 'Guia do Correspondente', 'icon' => 'file-text'],
                    'editor' => ['label' => 'Guia do Editor', 'icon' => 'inbox'],
                    'admin' => ['label' => 'Guia do Administrador', 'icon' => 'settings'],
                    'changelog' => ['label' => 'Atualizações e Novidades (v'.$currentVersion.')', 'icon' => 'tag'],
                ];
            @endphp

            @foreach ($tabs as $key => $meta)
                <button
                    type="button"
                    role="tab"
                    @click="tab = '{{ $key }}'"
                    :aria-selected="(tab === '{{ $key }}').toString()"
                    :class="tab === '{{ $key }}'
                        ? 'bg-brand-900 text-white border-brand-900'
                        : 'bg-white text-ink-600 border-slate-200 hover:bg-surface-subtle hover:text-ink-900'"
                    class="inline-flex h-8 items-center gap-1.5 rounded-md border px-3 text-xs font-semibold transition-colors cursor-pointer"
                >
                    <x-ui.icon :name="$meta['icon']" class="h-3.5 w-3.5" />
                    <span>{{ $meta['label'] }}</span>
                    @if ($user->role->value === $key)
                        <span class="rounded bg-gold-500/25 px-1.5 py-0.2 text-[10px] font-bold">Seu perfil</span>
                    @endif
                </button>
            @endforeach
        </div>
    </div>

    {{-- ===================================================================== --}}
    {{-- ABA 1: GUIA DO CORRESPONDENTE (DETALHADO)                             --}}
    {{-- ===================================================================== --}}
    <div x-show="tab === 'correspondente' || search.trim() !== ''" class="space-y-4">
        <div class="flex items-center justify-between">
            <h3 class="font-display text-sm font-extrabold uppercase tracking-wider text-brand-900">Guia do Correspondente</h3>
            <x-ui.button size="xs" :href="route('admin.posts.create')">
                <x-ui.icon name="plus" class="h-3.5 w-3.5" />
                <span>Criar Nova Matéria</span>
            </x-ui.button>
        </div>

        {{-- Tópico 1 --}}
        <section
            x-show="matches('primeiro acesso perfil senha congregacao vinculo automatico entrar')"
            class="rounded-lg border border-slate-200 bg-white p-5 space-y-2.5"
        >
            <h4 class="font-display text-base font-bold text-ink-900">1. Primeiro acesso, troca de senha e vínculo com sua congregação</h4>
            <ol class="list-decimal pl-5 space-y-1.5 text-sm text-ink-600 leading-relaxed">
                <li>Entre na <strong>Área Restrita</strong> (link no rodapé do portal) utilizando o e-mail e a senha inicial entregues pela secretaria.</li>
                <li>No primeiro acesso, clique no seu nome no rodapé da barra lateral (ou no canto superior direito) para abrir <strong>Meu Perfil</strong> e definir uma nova senha pessoal com pelo menos 8 caracteres.</li>
                <li>Se a sua conta já estiver vinculada a uma congregação padrão, ao abrir <strong>Meus Envios &rarr; Nova Publicação</strong> sua congregação já aparecerá selecionada automaticamente para facilitar o trabalho.</li>
            </ol>
        </section>

        {{-- Tópico 2 --}}
        <section
            x-show="matches('criar noticia artigo titulo resumo texto capa galeria fotos envio multiplo passo a passo')"
            class="rounded-lg border border-slate-200 bg-white p-5 space-y-2.5"
        >
            <h4 class="font-display text-base font-bold text-ink-900">2. Passo a passo para criar Notícias e Artigos com Galeria de Fotos</h4>
            <ol class="list-decimal pl-5 space-y-1.5 text-sm text-ink-600 leading-relaxed">
                <li>No menu lateral, clique em <strong>Meus Envios</strong> e depois no botão <strong>+ Nova Publicação</strong>.</li>
                <li>Escolha o <strong>Tipo Editorial</strong> (<em>Notícia</em> ou <em>Artigo</em>) e selecione a <strong>Categoria</strong> mais adequada (por exemplo: <em>Congregações</em>, <em>Jovens</em> ou <em>Círculo de Oração</em>).</li>
                <li>Preencha o <strong>Título</strong> (claro e objetivo), o <strong>Resumo / Linha Fina</strong> (texto curto que aparece na página inicial e ao compartilhar no WhatsApp) e o <strong>Conteúdo</strong> da matéria (use os botões <strong>N</strong>, <em>I</em>, <strong>H2</strong>, <strong>P</strong> e <strong>Citação</strong> acima do campo de texto para destacar partes importantes).</li>
                <li>Na coluna lateral direita, escolha a <strong>Imagem de Capa</strong> (você verá a prévia na hora e o sistema ajusta o tamanho automaticamente para abrir rápido no celular) e informe a legenda ou crédito do fotógrafo, se desejar.</li>
                <li>No bloco <strong>Galeria de Fotos</strong>, você pode selecionar várias fotos de uma só vez (até 20 imagens de até 5 MB cada). Todas ficam organizadas na galeria da matéria para o leitor clicar e ampliar.</li>
            </ol>
        </section>

        {{-- Tópico 3 --}}
        <section
            x-show="matches('rascunho enviar para aprovacao aguardando revisao bloqueio bloqueado diferenca')"
            class="rounded-lg border border-slate-200 bg-white p-5 space-y-3"
        >
            <h4 class="font-display text-base font-bold text-ink-900">3. Diferença entre "Salvar como Rascunho" e "Enviar para Aprovação"</h4>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                <div class="rounded-md border border-slate-200 bg-surface-subtle p-4">
                    <div class="flex items-center gap-2">
                        <x-ui.badge color="gray">Rascunho</x-ui.badge>
                        <span class="text-xs font-semibold text-ink-900">Privado e editável</span>
                    </div>
                    <p class="mt-2 text-xs text-ink-600 leading-relaxed">
                        Deixe desmarcada a opção <em>"Enviar imediatamente para Fila de Revisão"</em>. A matéria fica guardada apenas na sua lista de <strong>Meus Envios</strong>. Você pode voltar depois, revisar o texto, trocar a foto de capa ou acrescentar mais fotos antes de enviar.
                    </p>
                </div>

                <div class="rounded-md border border-[#FDE68A] bg-[#FFFBEB]/60 p-4">
                    <div class="flex items-center gap-2">
                        <x-ui.badge color="amber">Aguardando Revisão</x-ui.badge>
                        <span class="text-xs font-semibold text-[#B45309]">Enviado à equipe editorial</span>
                    </div>
                    <p class="mt-2 text-xs text-ink-600 leading-relaxed">
                        Marque <em>"Enviar imediatamente para Fila de Revisão ao salvar"</em> ou clique no botão <strong>Enviar p/ Revisão</strong> na lista de <strong>Meus Envios</strong>. <strong>Atenção:</strong> após enviada, a matéria fica <strong>bloqueada para edição e exclusão</strong> até que o Editor ou Administrador finalize a análise.
                    </p>
                </div>
            </div>
        </section>

        {{-- Tópico 4 --}}
        <section
            x-show="matches('acompanhar envio status resposta revisao devolvido ajustes observacao corrigir reenviar publicado')"
            class="rounded-lg border border-slate-200 bg-white p-5 space-y-4"
        >
            <h4 class="font-display text-base font-bold text-ink-900">4. Como acompanhar seu envio e ver a resposta da revisão</h4>

            <div class="overflow-x-auto rounded-md border border-slate-200">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-3.5 py-2.5 text-left font-semibold uppercase tracking-wider text-ink-400">Situação</th>
                            <th class="px-3.5 py-2.5 text-left font-semibold uppercase tracking-wider text-ink-400">O que significa</th>
                            <th class="px-3.5 py-2.5 text-left font-semibold uppercase tracking-wider text-ink-400">Você pode editar?</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white text-ink-600">
                        <tr>
                            <td class="px-3.5 py-2.5"><x-ui.badge color="gray">Rascunho</x-ui.badge></td>
                            <td class="px-3.5 py-2.5">Salvo apenas para você; ainda não foi enviado para análise.</td>
                            <td class="px-3.5 py-2.5 font-semibold text-emerald-700">Sim (editar, galeria e excluir)</td>
                        </tr>
                        <tr>
                            <td class="px-3.5 py-2.5"><x-ui.badge color="amber">Aguardando Revisão</x-ui.badge></td>
                            <td class="px-3.5 py-2.5">Na fila de leitura dos Editores e Administradores.</td>
                            <td class="px-3.5 py-2.5 font-semibold text-ink-400">Não (aguardando análise)</td>
                        </tr>
                        <tr>
                            <td class="px-3.5 py-2.5"><x-ui.badge color="emerald">Publicado</x-ui.badge></td>
                            <td class="px-3.5 py-2.5">Aprovado! Já está no ar no portal oficial da AD Teotônio Vilela.</td>
                            <td class="px-3.5 py-2.5 font-semibold text-ink-400">Não (alterações com Editor/Admin)</td>
                        </tr>
                        <tr>
                            <td class="px-3.5 py-2.5"><x-ui.badge color="rose">Devolvido para Ajustes</x-ui.badge></td>
                            <td class="px-3.5 py-2.5">A equipe editorial pediu algum ajuste antes de publicar e deixou uma orientação escrita.</td>
                            <td class="px-3.5 py-2.5 font-semibold text-emerald-700">Sim (corrigir e reenviar)</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="rounded-md border border-[#FECACA] bg-[#FEF2F2]/60 p-4 space-y-2">
                <p class="text-xs font-bold text-[#B91C1C]">O que fazer quando uma matéria for devolvida para ajustes:</p>
                <ol class="list-decimal pl-5 space-y-1 text-xs text-ink-900 leading-relaxed">
                    <li>No <strong>Dashboard</strong> ou em <strong>Meus Envios</strong>, procure a matéria marcada com o selo vermelho <strong>Devolvido</strong>.</li>
                    <li>Leia a <strong>Observação da Revisão</strong> exibida em vermelho logo abaixo do título — ali está exatamente o que o Editor ou Administrador pediu para corrigir ou completar.</li>
                    <li>Clique no botão <strong>Editar</strong>, faça os ajustes no texto, na imagem de capa ou na galeria de fotos.</li>
                    <li>Marque a opção <strong>"Enviar imediatamente para Fila de Revisão ao salvar"</strong> e clique em <strong>Salvar Alterações</strong>. A matéria voltará para <em>Aguardando Revisão</em> para nova aprovação.</li>
                </ol>
            </div>
        </section>

        {{-- Tópico 5 --}}
        <section
            x-show="matches('fotos boas praticas orientacao horizontal tamanho creditos permissoes limites')"
            class="rounded-lg border border-slate-200 bg-white p-5 space-y-2.5"
        >
            <h4 class="font-display text-base font-bold text-ink-900">5. Boas práticas de fotos e limites do perfil</h4>
            <ul class="list-disc pl-5 space-y-1.5 text-sm text-ink-600 leading-relaxed">
                <li><strong>Foto de capa:</strong> dê preferência a fotos na <strong>horizontal (deitadas)</strong>, bem iluminadas e sem textos colados sobre a imagem. Você pode enviar fotos direto da galeria do celular (até 5 MB por imagem).</li>
                <li><strong>Créditos:</strong> sempre que possível, informe o nome do fotógrafo ou do departamento de comunicação da congregação em <em>Legenda / Crédito da Capa</em>.</li>
                <li><strong>Limites do perfil:</strong> correspondentes podem criar apenas <em>Notícias</em> e <em>Artigos</em> próprios, não veem envios de outros correspondentes e não publicam diretamente no site — toda matéria passa pela aprovação da equipe editorial.</li>
            </ul>
        </section>
    </div>

    {{-- ===================================================================== --}}
    {{-- ABA 2: GUIA DO EDITOR                                                 --}}
    {{-- ===================================================================== --}}
    <div x-show="tab === 'editor' || search.trim() !== ''" class="space-y-4">
        <h3 class="font-display text-sm font-extrabold uppercase tracking-wider text-brand-900">Guia do Editor</h3>

        <section
            x-show="matches('fila revisao aprovar devolver motivo observacao correspondente publicar')"
            class="rounded-lg border border-slate-200 bg-white p-5 space-y-2.5"
        >
            <h4 class="font-display text-base font-bold text-ink-900">1. Como operar a Fila de Revisão</h4>
            <ol class="list-decimal pl-5 space-y-1.5 text-sm text-ink-600 leading-relaxed">
                <li>O número amarelo ao lado de <strong>Fila de Revisão</strong> no menu lateral indica quantas matérias enviadas pelos correspondentes aguardam análise.</li>
                <li>Clique em <strong>Analisar</strong> para ler o texto completo, conferir a foto de capa e verificar todas as imagens da galeria.</li>
                <li>Se quiser fazer uma pequena correção de ortografia ou ajustar a categoria antes de liberar, clique em <strong>Editar antes de aprovar</strong>.</li>
                <li><strong>Aprovar e Publicar:</strong> clique no botão verde para colocar a matéria imediatamente no ar no portal público.</li>
                <li><strong>Devolver para Ajustes:</strong> se faltar alguma informação importante ou foto adequada, escreva uma orientação clara no campo <em>Motivo / orientações</em> (obrigatório) e clique em <strong>Devolver ao Correspondente</strong>. O correspondente verá seu recado e poderá corrigir e reenviar.</li>
            </ol>
        </section>

        <section
            x-show="matches('publicacoes noticias artigos missoes licoes categorias autores colunistas destaque capa')"
            class="rounded-lg border border-slate-200 bg-white p-5 space-y-2.5"
        >
            <h4 class="font-display text-base font-bold text-ink-900">2. Publicações, Categorias e Autores/Colunistas</h4>
            <ul class="list-disc pl-5 space-y-1.5 text-sm text-ink-600 leading-relaxed">
                <li><strong>Publicações:</strong> Editores podem criar e publicar diretamente <em>Notícias</em>, <em>Artigos</em>, <em>Missões</em> e <em>Lições Bíblicas</em>, além de escolher se uma matéria aparece no carrossel do topo ou como destaque principal em <em>Últimas Notícias</em>.</li>
                <li><strong>Categorias:</strong> Em <strong>Categorias</strong>, organize os temas que aparecem no menu <em>Notícias</em> do portal e defina a ordem de exibição.</li>
                <li><strong>Autores / Colunistas:</strong> Cadastre pastores e professores com foto de perfil para assinar os <em>Artigos</em> e aparecer na faixa de colunistas da página inicial.</li>
            </ul>
        </section>

        <section
            x-show="matches('eventos agenda tv ad videos youtube destaque sincronizar atualizacao automatica')"
            class="rounded-lg border border-slate-200 bg-white p-5 space-y-2.5"
        >
            <h4 class="font-display text-base font-bold text-ink-900">3. Agenda de Eventos e TV AD / Vídeos</h4>
            <ul class="list-disc pl-5 space-y-1.5 text-sm text-ink-600 leading-relaxed">
                <li><strong>Eventos (Agenda):</strong> Cadastre data e horário de início, congregação anfitriã (ou outro local) e resumo. Os 4 próximos eventos futuros aparecem automaticamente na página inicial com o selo de <strong>Dia e Mês</strong>.</li>
                <li><strong>TV AD / Vídeos:</strong> Os novos vídeos do canal oficial da igreja no YouTube são trazidos automaticamente de hora em hora. Você também pode clicar em <strong>Sincronizar YouTube agora</strong> ou colar o link de qualquer vídeo ou transmissão manualmente.</li>
                <li><strong>Vídeo em destaque na página inicial:</strong> Ao clicar em <strong>Destacar</strong> em um vídeo, o sistema troca automaticamente o destaque anterior, mantendo sempre um único vídeo principal no quadro <em>TV AD Teotônio Vilela</em>.</li>
            </ul>
        </section>
    </div>

    {{-- ===================================================================== --}}
    {{-- ABA 3: GUIA DO ADMINISTRADOR                                          --}}
    {{-- ===================================================================== --}}
    <div x-show="tab === 'admin' || search.trim() !== ''" class="space-y-4">
        <h3 class="font-display text-sm font-extrabold uppercase tracking-wider text-brand-900">Guia do Administrador</h3>

        <section
            x-show="matches('congregacoes banners palavra do pastor campanha lateral topo medidas tamanho dimensoes imagem png jpg contas bancarias pix')"
            class="rounded-lg border border-slate-200 bg-white p-5 space-y-3"
        >
            <h4 class="font-display text-base font-bold text-ink-900">1. Congregações, Banners e Contas Bancárias / PIX</h4>
            <ul class="list-disc pl-5 space-y-1.5 text-sm text-ink-600 leading-relaxed">
                <li><strong>Congregações:</strong> Mantenha o Templo Sede e todas as congregações atualizadas com bairro, endereço, pastor ou dirigente, horários de cultos, link do Google Maps e foto da fachada. Cada congregação ganha automaticamente sua própria página no portal com suas notícias e eventos.</li>
                <li><strong>Banners:</strong> Gerencie as artes do carrossel principal do topo e do quadro lateral de campanha (como <em>Palavra do Pastor</em> ou avisos especiais), podendo programar data de início e fim de exibição.</li>
                <li><strong>Contas / PIX:</strong> Cadastre bancos e chaves PIX exibidos na faixa azul de contribuição da página inicial. Se nenhuma conta estiver ativa, a faixa fica oculta automaticamente sem deixar espaços vazios.</li>
            </ul>

            <div class="rounded-md border border-slate-200 bg-surface-subtle p-4 space-y-2 text-xs text-ink-600">
                <p class="font-semibold text-ink-900">Tamanhos recomendados e área segura para Banners</p>
                <ul class="list-disc pl-5 space-y-1.5 leading-relaxed">
                    <li>
                        <strong class="text-ink-900">Topo (Destaque Principal):</strong> tamanho recomendado <strong>1920 &times; 720 px</strong> (também compatível com <strong>1920 &times; 600 px</strong> ou <strong>1920 &times; 800 px</strong>). Mantenha rostos e textos nos 70% centrais e evite informações nos 20% inferiores, onde aparecem o título e os controles.
                    </li>
                    <li>
                        <strong class="text-ink-900">Lateral / Campanha:</strong> tamanho recomendado <strong>800 &times; 600 px</strong> (ou <strong>1080 &times; 1080 px</strong>, formato quadrado de Instagram). Evite textos colados na borda inferior.
                    </li>
                    <li>
                        <strong class="text-ink-900">Formato:</strong> envie em <strong>PNG</strong> (para artes com texto) ou <strong>JPG</strong> (para fotos), de preferência abaixo de 2 MB — o portal otimiza a imagem automaticamente para carregar rápido no celular.
                    </li>
                </ul>
            </div>
        </section>

        <section
            x-show="matches('paginas institucionais historico cremos diretoria lgpd usuarios desativar bloquear conta')"
            class="rounded-lg border border-slate-200 bg-white p-5 space-y-2.5"
        >
            <h4 class="font-display text-base font-bold text-ink-900">2. Páginas Institucionais e Gestão de Usuários</h4>
            <ul class="list-disc pl-5 space-y-1.5 text-sm text-ink-600 leading-relaxed">
                <li><strong>Páginas Institucionais:</strong> Atualize livremente <em>Histórico</em>, <em>Cremos</em>, <em>Diretoria</em>, <em>Galeria de Pastores</em>, <em>Departamentos</em> e <em>LGPD</em>, definindo se cada página aparece no menu superior, no rodapé ou como página avulsa.</li>
                <li><strong>Usuários &amp; Perfis:</strong> Cadastre contas de <em>Correspondente</em> (já vinculando à congregação padrão), <em>Editor</em> ou <em>Administrador</em>.</li>
                <li><strong>Desativação segura de acesso:</strong> Quando um colaborador deixar de atuar na comunicação, não é preciso apagar o usuário — basta editá-lo e desmarcar <strong>Conta ativa</strong>. O acesso é encerrado imediatamente e todo o histórico de matérias publicadas fica preservado.</li>
            </ul>
        </section>

        <section
            x-show="matches('mensagens contato configuracoes sede horarios redes sociais youtube auditoria historico')"
            class="rounded-lg border border-slate-200 bg-white p-5 space-y-2.5"
        >
            <h4 class="font-display text-base font-bold text-ink-900">3. Mensagens de Contato, Configurações Gerais e Auditoria</h4>
            <ul class="list-disc pl-5 space-y-1.5 text-sm text-ink-600 leading-relaxed">
                <li><strong>Mensagens:</strong> Leia, acompanhe e arquive as mensagens enviadas pelos visitantes através da página <em>Fale Conosco</em>.</li>
                <li><strong>Configurações:</strong> Altere nome do portal, endereço e horários de cultos do Templo Sede, telefone, e-mail, links das redes sociais, código do canal do YouTube (para atualização automática da TV AD) e quais seções ficam visíveis na página inicial.</li>
                <li><strong>Auditoria:</strong> Consulte o histórico completo de quem aprovou, devolveu, criou ou alterou conteúdos, usuários e configurações no painel.</li>
            </ul>
        </section>
    </div>

    {{-- ===================================================================== --}}
    {{-- ABA 4: ATUALIZAÇÕES E NOVIDADES                                       --}}
    {{-- ===================================================================== --}}
    <div x-show="tab === 'changelog' || search.trim() !== ''" class="space-y-4">
        <div class="rounded-lg border border-slate-200 bg-white p-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-ink-400">Versão Atual do Portal</p>
                    <h3 class="mt-0.5 font-display text-xl font-extrabold text-brand-900">v{{ $currentVersion }}</h3>
                </div>
                <p class="max-w-md text-xs text-ink-600">
                    Aqui você acompanha todas as novidades, melhorias e correções entregues no portal e no painel administrativo da AD Teotônio Vilela.
                </p>
            </div>
        </div>

        @foreach ($releases as $release)
            <article
                x-show="matches(@js($release['version'].' '.$release['title'].' '.$release['summary'].' '.implode(' ', $release['added'] ?? [])))"
                class="rounded-lg border border-slate-200 bg-white p-5 space-y-4"
            >
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                    <div class="flex items-center gap-2.5">
                        <span class="rounded-md bg-brand-900 px-2.5 py-0.5 font-mono text-xs font-bold text-white">v{{ $release['version'] }}</span>
                        <h4 class="font-display text-base font-bold text-ink-900">{{ $release['title'] }}</h4>
                    </div>
                    <time class="text-xs font-medium text-ink-400">
                        {{ \Illuminate\Support\Carbon::parse($release['date'])->format('d/m/Y') }}
                    </time>
                </div>

                <p class="text-sm text-ink-600 leading-relaxed">{{ $release['summary'] }}</p>

                @if (! empty($release['added']))
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">O que há de novo</p>
                        <ul class="mt-1.5 list-disc pl-5 space-y-1 text-xs text-ink-600">
                            @foreach ($release['added'] as $line)
                                <li>{{ $line }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if (! empty($release['changed']))
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-brand-800">Melhorias</p>
                        <ul class="mt-1.5 list-disc pl-5 space-y-1 text-xs text-ink-600">
                            @foreach ($release['changed'] as $line)
                                <li>{{ $line }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if (! empty($release['fixed']))
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-[#B45309]">Correções</p>
                        <ul class="mt-1.5 list-disc pl-5 space-y-1 text-xs text-ink-600">
                            @foreach ($release['fixed'] as $line)
                                <li>{{ $line }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </article>
        @endforeach
    </div>
</div>
@endsection
