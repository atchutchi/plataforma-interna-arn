# Piloto interno de leitura de comunicados

Estado em 7 de dezembro de 2026, segundo as saídas de consola e os recibos comunicados pelo responsável. O âmbito do piloto é a leitura de comunicados institucionais publicados. O pacote corresponde ao commit `1edb3cbd` da PR #87. Os recibos integrais ficam no ambiente em que foram produzidos.

## Ensaios na VM isolada

Com um leitor FastCGI activo, a guarda recusou a aquisição de exclusividade pelo operador. Durante a manutenção recusou novos leitores. Depois da saída do leitor, o operador conseguiu obter exclusividade. O ensaio confirmou as permissões efectivas do Application Pool nos recursos testados. O restauro de ficheiros e do estado da guarda passou, incluindo a persistência do marcador e do recibo depois de reciclar o pool. O restauro SQL confirmou as 12 tabelas com contagens, checksums e estruturas equivalentes. A interrupção do processo de migração permitiu testar a retoma até à fase final.

O teste de autorização recusou o acesso anónimo, o leitor sem permissão e o leitor após revogação. O leitor autorizado viu apenas o comunicado institucional publicado. O rascunho, o comunicado por unidade e o expirado ficaram ocultos. No navegador, o responsável entrou com o código temporário de ensaio, leu o comunicado e terminou a sessão. O painel devolveu 403 após a saída. A página inicial e a página de login do site em manutenção devolveram 503.

## Aplicação no servidor .205

O DNS interno passou a resolver `intranet-hml.arn.gw` para o servidor e o acesso HTTPS foi testado a partir da rede interna. O candidato foi verificado com 1600 ficheiros e 29 pacotes. O núcleo e o tema ARN foram instalados e ficaram inactivos nesse passo. O servidor usa IIS e a instância MySQL dedicada da ARN. O Wamp foi preservado e os dados de ensaio ficaram na VM.

Antes da migração foram confirmados o backup de 3867 ficheiros do site e dois de configuração privada, o inventário de permissões e a exportação SQL de 12 tabelas. O ensaio de restauro descrito acima corresponde à VM. Durante a ligação da guarda, o site devolveu 500. A reposição da leitura do Application Pool em `wp-config.php` recuperou as duas respostas 503. O teste seguinte confirmou a sequência 200, 503 com `Retry-After: 300` e 200 no posto autorizado.

Na janela de manutenção confirmada pelo responsável, a migração da base `arnplataforma` registou os seguintes recibos em 7 de dezembro de 2026.

| Recibo | Fase | Hora UTC |
| --- | --- | --- |
| 00000001 | started | 15:18:30 |
| 00000002 | identity | 15:18:30 |
| 00000003 | authorization | 15:18:31 |
| 00000004 | communications | 15:18:31 |
| 00000005 | complete | 15:18:31 |

O operador confirmou o recibo final `receipt-00000005.json`. Depois da migração, tanto `/` como `/wp-login.php` devolveram 503 no teste reportado. A manutenção ficou activa.

## O que falta para abrir o piloto

O último endereço de retorno calculado pelo WordPress usava o nome DuckDNS. Falta confirmar que o endereço efectivo e o URI registado no cliente Google coincidem no nome HTTPS escolhido para o piloto. Seguem-se a activação controlada, a validação com uma conta institucional autorizada e um comunicado real aprovado, a recusa de um utilizador sem permissão e a confirmação da saída da sessão. A abertura aos leitores da rede interna depende da aceitação desse percurso.
