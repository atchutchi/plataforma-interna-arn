# Abertura faseada da Plataforma Interna da ARN

Decisão de 11 de Dezembro de 2026. Abrir primeiro o Calendário, depois Documentos. Cada módulo passa pelo laboratório antes da abertura na rede interna. A manutenção do .205 mantém-se activa durante a preparação e o Wamp fica intacto. Usar dados fictícios no laboratório e criar os conteúdos institucionais no próprio ambiente de destino.

## Fase 1. Calendário

- Todos os colaboradores com conta institucional activa consultam os eventos publicados para toda a ARN. Os leitores podem consultar a lista e o detalhe. Rascunhos, eventos arquivados e eventos destinados a uma unidade ficam fora desta abertura.
- A equipa editorial, com concessão institucional explícita, cria rascunhos e publica eventos. Os leitores e a secretaria, quando tenham apenas o perfil de leitura, recebem recusa nas operações de escrita. O papel nativo de administrador do WordPress não substitui a concessão.
- O núcleo F1-12 já tem versões, transições, política de eventos e persistência. O acesso actual exige sessões de laboratório, elenco fictício e unidades LAB-A/LAB-B. O Calendário institucional usa a sessão nativa emitida pelo login Google. A concessão de leitura é a de colaborador e a equipa editorial necessita também da concessão de gestor de eventos institucionais. O repositório verifica a autorização dentro da transacção. A primeira fase só expõe eventos para toda a ARN.
- A instalação das tabelas segue a migração protegida e regista a fase calendar. A libertação valida as tabelas, incluindo quando a instalação anterior só tinha Comunicados. O ensaio de interrupção e retoma e a validação no IIS precedem a abertura do módulo.
- Aceitação. Um editor publica um evento sintético e dois colaboradores autorizados conseguem lê-lo. Um leitor tenta criar e publicar e recebe recusa sem escrita. Validar ainda sessão anónima, conta suspensa, concessão revogada, rascunho invisível e o comportamento da leitura de um evento cancelado. Confirmar listagem e detalhe no telemóvel e no desktop.

## Fase 2. Documentos

- Todos os colaboradores com conta institucional activa consultam os documentos disponibilizados a toda a ARN. Só o perfil explícito da secretaria pode carregar ficheiros. Decidir quem disponibiliza e arquiva os documentos antes de activar essas operações.
- O catálogo, a validação de ficheiros e o armazenamento privado já existem para laboratório. A adaptação deve servir cada descarga através de uma verificação da sessão e da visibilidade do documento. O ficheiro permanece fora da raiz pública do IIS e a biblioteca pública do WordPress permanece fora deste fluxo.
- Aceitação. A secretaria carrega um ficheiro válido e outro colaborador consegue abrir o documento disponibilizado. Um leitor e um editor de Calendário recebem recusa ao tentar carregar. Confirmar a recusa de ficheiros inválidos, de pedidos anónimos, de acesso directo a ficheiros e de acesso após revogação. Ensaiar backup e restauro dos metadados e dos ficheiros em conjunto.

A designação «todos» refere-se aos colaboradores autorizados da ARN. A abertura de uma fase depende de CI verde, ensaio com perfis separados, prova de restauro aplicável e validação numa janela no .205. A integração Google Calendar e a disponibilização pública ficam fora desta sequência.


### Preparação do Calendário no laboratório

A opção `ARN_INSTITUTIONAL_CALENDAR_ENABLED` selecciona o modo institucional e exige também `ARN_INSTITUTIONAL_IDENTITY_ENABLED` e o cliente Google institucional configurado. Depois da migração, o operador provisiona uma página WordPress de raiz publicada, com o título «Calendário», slug `calendario` e conteúdo exacto `<!-- wp:arn/f112-view {"module":"calendar"} /-->`. Confirmar primeiro que o slug está livre ou já corresponde a esta página. O painel mostra a ligação ao Calendário quando a página e a permissão de leitura estão disponíveis. O formulário editorial usa `wp-admin/admin.php?page=arn-calendar`.

Executar `npm run test:institutional-calendar:integration` no WordPress de testes. O ensaio usa contas, vínculos, concessões e eventos sintéticos. Emite a sessão com o mesmo serviço usado pelo callback Google, sem autenticar uma conta real no fornecedor. A leitura e publicação não dependem do elenco fictício F1-12. Os avisos internos e a sincronização Google Calendar ficam fora da primeira fase.
