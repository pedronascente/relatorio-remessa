# Fase 1 - Frontend

Implementado com Vue 3, Composition API e TypeScript.

## Funcionalidades

- Formulario com competencia, data de validacao e tipo de relatorio.
- Validacao de competencia `MM/AAAA` e data real.
- Botao desabilitado quando os parametros estao invalidos ou ha geracao em andamento.
- Processamento simulado com Promise e atraso controlado.
- Historico simulado com 10 registros.
- Pesquisa, filtros, ordenacao, paginacao e estado vazio.
- Modal de detalhes com linha do tempo.
- Exportacao, retry e exclusao apenas simulados.
- Toasts de sucesso, erro e informacao.

## Componentizacao

Componentes especificos ficam em `resources/js/components/reports`. Componentes reutilizaveis ficam em `resources/js/components/common`. Mocks ficam atras de `resources/js/services/reportService.ts`, para troca futura por API real.
