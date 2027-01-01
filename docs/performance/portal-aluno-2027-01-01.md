# Performance do portal do aluno

Revisão local de 01/01/2027. Base: `ccda378` (produção na abertura da revisão). Alterações preparadas na branch `codex/performance-portal-aluno`; ainda não publicadas.

## Custos encontrados

- O roteador importava diretamente telas da equipe, fazendo o aluno baixar e analisar financeiro, agenda, painel e montador na entrada.
- A foto do Perfil era o arquivo original, sem miniatura. Nos logs de produção houve uma resposta de aproximadamente 2,45 MB para um avatar de 76 px.
- O Perfil consultava avaliações físicas embora essa seção já tivesse sido retirada da tela.
- A página inicial recebia a ficha completa e até 30 sessões, incluindo prescrições e progresso que ela não exibe.
- A barra fixa usava desfoque de fundo; as atualizações ao retornar à aba também escondiam temporariamente o conteúdo já carregado.

## Alterações locais

1. Telas da equipe passam a carregar sob demanda. As rotas e permissões permanecem iguais.
2. Foto do aluno passa a usar uma miniatura JPEG privada de até 256 x 256 px, gerada uma vez a partir do original. O original é preservado. Fotos existentes também são atendidas sem novo upload. A imagem tem recorte central e orientação EXIF quando disponível; o Docker inclui a extensão EXIF.
3. A miniatura permite revalidação privada por ETag. O servidor continua conferindo autenticação e versão da credencial antes de responder 200 ou 304. Dados JSON continuam com no-store.
4. A página inicial pede uma resposta resumida, mantendo calendário, próxima divisão e sessão em andamento. A página de treinos continua recebendo a prescrição completa.
5. O Perfil deixa de consultar e retornar medidas físicas sem uso na interface.
6. A barra mantém formato, sombra e área segura, com fundo sólido e sem backdrop-filter. Atualizações das telas de treino não escondem o conteúdo já carregado durante a consulta.

## Comparação medida

| Medida | Antes | Depois |
| --- | ---: | ---: |
| JavaScript de entrada, sem compressão | 573.190 bytes | 167.711 bytes |
| JavaScript de entrada, gzip | 167.912 bytes | 64.667 bytes |
| JSON da tela inicial, aluno de demonstração | 11.577 bytes | 1.554 bytes |
| Consultas da ação inicial, cenário local | 5 | 4 |
| JSON do Perfil, aluno de demonstração | 523 bytes | 383 bytes |
| Consultas da ação de Perfil, cenário local | 3 | 2 |
| Foto local usada no teste | 19.845 bytes | 3.840 bytes |

O JavaScript de entrada caiu aproximadamente 61% em gzip. A resposta da página inicial caiu aproximadamente 87%. Tamanhos de dados e imagem dependem do aluno. Os totais de consultas acima são das ações do controller, sem incluir middleware; o cenário local possui a simulação de conquistas ativa.

Em 40 amostras intercaladas por versão, após aquecimento do processo PHP, a mediana da ação inicial foi de 4,85 ms para 3,70 ms e a do Perfil foi de 1,63 ms para 1,00 ms. São medições com SQLite local, sem HTTP, rede, concorrência ou renderização. Não representam o tempo que um aluno verá no Railway.

## Validação

- Build Vite aprovado.
- Suíte completa: 239 testes de backend aprovados; quatro testes de frontend aprovados.
- Regressões do portal: 30 testes aprovados, incluindo resumo da página inicial, prescrição completa, segurança das fotos, revalidação, credencial revogada e troca de foto.
- Chrome headless com viewport 390 x 844, CPU limitada em 4x, latência de 100 ms e download de 200.000 bytes/s: página inicial e Perfil funcionaram sem exceções JavaScript nem rolagem horizontal.
- Nessa execução, o cartão inicial ficou pronto em cerca de 3,1 s. É uma amostra em ambiente emulado, sem comparação anterior de navegador; não é garantia de desempenho num aparelho real.
- Nenhum script de telas da equipe foi solicitado durante o teste do aluno. O calendário manteve a página aberta, a imagem entregue tinha 256 x 256 px e a barra estava sem blur.

## Limites e próximos passos

A verificação de sessão por navegação permanece ativa. Não foi adicionado cache de prescrições ou de permissões. A resposta de foto só pode ser revalidada após passar pelo middleware; não foi permitido cache público.

Não houve publicação nem alteração de dados de produção. Após aprovação e publicação, comparar no mesmo celular e na mesma rede: primeira abertura, navegação Início/Perfil/Treinos, foto já visitada, retorno à aba e sessão em andamento. Comparar também métricas do servidor em janelas equivalentes antes de atribuir variação ao frontend.
