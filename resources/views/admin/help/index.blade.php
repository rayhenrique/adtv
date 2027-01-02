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
                    'novidades' => ['label' => 'Atualizações e Novidades (v'.$currentVersion.')', 'icon' => 'tag'],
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
                <li>Preencha o <strong>Título</strong> (claro e objetivo), o <strong>Resumo / Linha Fina</strong> (texto curto que aparece na página inicial e ao compartilhar no WhatsApp) e escreva o <strong>Conteúdo</strong> no editor visual — <strong>não é preciso saber HTML</strong>: use os botões de <strong>Negrito</strong>, <em>Itálico</em>, <strong>Subtítulos</strong>, <strong>Citação</strong>, <strong>Listas</strong> e <strong>Link</strong>, ou cole textos prontos do Word, Google Docs e ChatGPT (inclusive pelo botão <strong>Colar Markdown / Texto</strong>).</li>
                <li>Na coluna lateral direita, escolha a <strong>Imagem de Capa</strong> (você verá a prévia na hora e o sistema ajusta o tamanho automaticamente para abrir rápido no celular) e informe a legenda ou crédito do fotógrafo, se desejar.</li>
                <li>No bloco <strong>Galeria de Fotos</strong>, você pode selecionar várias fotos de uma só vez (até 10 fotos por postagem, de até 5 MB cada). Todas ficam organizadas na galeria da matéria para o leitor clicar e ampliar.</li>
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
                <li><strong>Eventos (Agenda):</strong> Cadastre data e horário de início, congregação anfitriã (ou outro local), resumo e escreva a programação completa no editor visual — sem precisar saber HTML. Os 4 próximos eventos futuros aparecem automaticamente na página inicial com o selo de <strong>Dia e Mês</strong>.</li>
                <li><strong>TV AD / Vídeos:</strong> Os novos vídeos do canal oficial da igreja no YouTube são trazidos automaticamente de hora em hora. Você também pode clicar em <strong>Sincronizar YouTube agora</strong> ou colar o link de qualquer vídeo ou transmissão manualmente.</li>
                <li><strong>Vídeo em destaque na página inicial:</strong> Ao clicar em <strong>Destacar</strong> em um vídeo, o sistema troca automaticamente o destaque anterior, mantendo sempre um único vídeo principal no quadro <em>TV AD Teotônio Vilela</em>.</li>
            </ul>
        </section>
    </div>

    {{-- ===================================================================== --}}
    {{-- ABA 3: GUIA DO ADMINISTRADOR (MANUAL COMPLETO)                        --}}
    {{-- ===================================================================== --}}
    <div
        x-show="tab === 'admin' || search.trim() !== ''"
        x-data="{
            openModules: ['dashboard'],
            toggleModule(id) {
                if (this.openModules.includes(id)) {
                    this.openModules = this.openModules.filter((item) => item !== id);
                } else {
                    this.openModules = [...this.openModules, id];
                }
            },
            isModuleOpen(id) {
                return search.trim() !== '' || this.openModules.includes(id);
            },
            expandAll() {
                this.openModules = @js(array_column($guideModules, 'id'));
            },
            collapseAll() {
                this.openModules = [];
            }
        }"
        class="space-y-6"
    >
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="font-display text-sm font-extrabold uppercase tracking-wider text-brand-900">Guia do Administrador</h3>
                <p class="mt-0.5 text-xs text-ink-600">Visão completa dos perfis de acesso e manual passo a passo de todos os 15 módulos do painel.</p>
            </div>
        </div>

        {{-- Seção 1: Perfis de Acesso e Permissões --}}
        <section
            x-show="matches('perfis acesso permissoes administrador editor correspondente tabela comparativa pode fazer')"
            class="rounded-lg border border-slate-200 bg-white p-5 space-y-5"
        >
            <div>
                <h4 class="font-display text-base font-bold text-ink-900">Perfis de Acesso e Permissões</h4>
                <p class="mt-1 text-xs text-ink-600 leading-relaxed">
                    O painel conta com três perfis pensados para a rotina da igreja. Cada pessoa enxerga apenas as ferramentas necessárias ao seu trabalho, garantindo organização e segurança.
                </p>
            </div>

            {{-- Cards Resumo dos 3 Perfis --}}
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
                @foreach ($guideRoles as $roleInfo)
                    <div class="rounded-md border border-slate-200 bg-surface-subtle p-4 flex flex-col space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <x-ui.badge :color="$roleInfo['badge_color']">{{ $roleInfo['label'] }}</x-ui.badge>
                            @if ($user->role->value === $roleInfo['key'])
                                <span class="text-[10px] font-bold uppercase tracking-wider text-brand-900">Seu perfil</span>
                            @endif
                        </div>

                        <p class="text-xs font-semibold text-ink-900 leading-relaxed">{{ $roleInfo['summary'] }}</p>
                        <p class="text-xs text-ink-600 leading-relaxed">{{ $roleInfo['practical_use'] }}</p>

                        <div class="space-y-1.5 border-t border-slate-200 pt-3">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">O que pode fazer</p>
                            <ul class="list-disc pl-4 space-y-1 text-xs text-ink-600 leading-relaxed">
                                @foreach ($roleInfo['can_do'] as $item)
                                    <li>{{ $item }}</li>
                                @endforeach
                            </ul>
                        </div>

                        <div class="space-y-1.5 border-t border-slate-200 pt-3 mt-auto">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-[#B91C1C]">O que não pode fazer</p>
                            <ul class="list-disc pl-4 space-y-1 text-xs text-ink-600 leading-relaxed">
                                @foreach ($roleInfo['cannot_do'] as $item)
                                    <li>{{ $item }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Tabela Comparativa de Permissões --}}
            <div class="space-y-2">
                <p class="text-xs font-bold text-ink-900">Comparativo rápido de acesso por módulo</p>
                <div class="overflow-x-auto rounded-md border border-slate-200">
                    <table class="min-w-full divide-y divide-slate-200 text-xs">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-3.5 py-2.5 text-left font-semibold uppercase tracking-wider text-ink-400">Módulo</th>
                                <th class="px-3.5 py-2.5 text-left font-semibold uppercase tracking-wider text-brand-900">Administrador</th>
                                <th class="px-3.5 py-2.5 text-left font-semibold uppercase tracking-wider text-emerald-700">Editor</th>
                                <th class="px-3.5 py-2.5 text-left font-semibold uppercase tracking-wider text-[#B45309]">Correspondente</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white text-ink-600">
                            @foreach ($permissionMatrix as $row)
                                <tr class="hover:bg-slate-50/70 transition-colors">
                                    <td class="px-3.5 py-2.5 font-semibold text-ink-900">{{ $row['module'] }}</td>
                                    <td class="px-3.5 py-2.5">{{ $row['admin'] }}</td>
                                    <td class="px-3.5 py-2.5 {{ $row['editor'] === 'Sem acesso' ? 'text-ink-400' : '' }}">{{ $row['editor'] }}</td>
                                    <td class="px-3.5 py-2.5 {{ $row['correspondente'] === 'Sem acesso' ? 'text-ink-400' : '' }}">{{ $row['correspondente'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        {{-- Seção 2: Guia Completo por Módulo --}}
        <section class="space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h4 class="font-display text-base font-bold text-ink-900">Guia Completo por Módulo</h4>
                    <p class="text-xs text-ink-600">Clique em qualquer módulo abaixo para abrir o passo a passo, quem tem acesso e boas práticas.</p>
                </div>
                <div class="flex items-center gap-1.5">
                    <button
                        type="button"
                        @click="expandAll()"
                        class="inline-flex h-8 items-center rounded-md border border-slate-200 bg-white px-2.5 text-xs font-semibold text-ink-600 hover:bg-surface-subtle hover:text-ink-900 transition-colors cursor-pointer"
                    >
                        Expandir todos
                    </button>
                    <button
                        type="button"
                        @click="collapseAll()"
                        class="inline-flex h-8 items-center rounded-md border border-slate-200 bg-white px-2.5 text-xs font-semibold text-ink-600 hover:bg-surface-subtle hover:text-ink-900 transition-colors cursor-pointer"
                    >
                        Recolher todos
                    </button>
                </div>
            </div>

            <div class="space-y-2.5">
                @foreach ($guideModules as $module)
                    @php
                        $searchBlob = implode(' ', [
                            $module['title'],
                            $module['keywords'],
                            $module['purpose'],
                            $module['access_note'],
                            implode(' ', $module['steps']),
                            implode(' ', $module['tips']),
                        ]);
                    @endphp
                    <article
                        x-show="matches(@js($searchBlob))"
                        class="rounded-lg border border-slate-200 bg-white overflow-hidden"
                    >
                        <button
                            type="button"
                            @click="toggleModule('{{ $module['id'] }}')"
                            :aria-expanded="isModuleOpen('{{ $module['id'] }}').toString()"
                            class="flex w-full items-center justify-between gap-3 px-5 py-3.5 text-left hover:bg-surface-subtle/70 transition-colors cursor-pointer"
                        >
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md bg-brand-50 text-brand-900">
                                    <x-ui.icon :name="$module['icon']" class="h-4 w-4" />
                                </span>
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-display text-sm font-bold text-ink-900">{{ $module['number'] }}. {{ $module['title'] }}</span>
                                    </div>
                                    <div class="mt-1 flex flex-wrap gap-1">
                                        @foreach ($module['access_badges'] as $badge)
                                            <x-ui.badge :color="$badge['color']">{{ $badge['label'] }}</x-ui.badge>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                            <span
                                class="inline-flex shrink-0 text-ink-400 transition-transform duration-150"
                                :class="isModuleOpen('{{ $module['id'] }}') ? 'rotate-180 text-brand-900' : ''"
                            >
                                <x-ui.icon name="chevron-down" class="h-4 w-4" />
                            </span>
                        </button>

                        <div
                            x-cloak
                            x-show="isModuleOpen('{{ $module['id'] }}')"
                            x-transition.opacity.duration.150ms
                            class="border-t border-slate-100 px-5 py-4 space-y-4 text-sm text-ink-600"
                        >
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div class="rounded-md border border-slate-200 bg-surface-subtle p-3.5 space-y-1">
                                    <p class="text-[11px] font-bold uppercase tracking-wider text-brand-900">Para que serve</p>
                                    <p class="text-xs leading-relaxed text-ink-600">{{ $module['purpose'] }}</p>
                                </div>
                                <div class="rounded-md border border-slate-200 bg-surface-subtle p-3.5 space-y-1">
                                    <p class="text-[11px] font-bold uppercase tracking-wider text-brand-900">Quem tem acesso</p>
                                    <p class="text-xs leading-relaxed text-ink-600">{{ $module['access_note'] }}</p>
                                </div>
                            </div>

                            <div class="space-y-1.5">
                                <p class="text-xs font-bold text-ink-900">Passo a passo rápido de uso</p>
                                <ol class="list-decimal pl-5 space-y-1.5 text-xs leading-relaxed text-ink-600">
                                    @foreach ($module['steps'] as $step)
                                        <li>{{ $step }}</li>
                                    @endforeach
                                </ol>
                            </div>

                            <div class="rounded-md border border-slate-200 bg-surface-subtle/70 p-3.5 space-y-1.5">
                                <p class="text-xs font-bold text-ink-900">Dicas e boas práticas</p>
                                <ul class="list-disc pl-5 space-y-1 text-xs leading-relaxed text-ink-600">
                                    @foreach ($module['tips'] as $tip)
                                        <li>{{ $tip }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    </div>

    {{-- ===================================================================== --}}
    {{-- ABA 4: ATUALIZAÇÕES E NOVIDADES                                       --}}
    {{-- ===================================================================== --}}
    <div x-show="tab === 'novidades' || search.trim() !== ''" class="space-y-4">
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
