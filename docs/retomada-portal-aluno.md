# Retomada do portal do aluno

## Trabalho local salvo

Branch: `codex/destaque-evolucao-aluno`, baseada na versão de performance já publicada (`c5da112`).

Pacote aprovado para publicação:

- Cartão contextual "Sua evolução" no início: primeiro treino, primeira conclusão, total do mês ou frequência semanal da ficha atingida.
- Sequência semanal e lista extra de histórico foram retiradas da prévia.
- Convite de feedback abaixo da evolução, após o primeiro treino concluído.
- Três respostas rápidas e sugestão opcional de até 400 caracteres.
- Resposta salva no servidor; novo convite e novo envio somente após 7 dias. "Agora não" adia até o dia seguinte no navegador.
- Consulta em `/interno/feedbacks`, somente para contas explicitamente internas da WNFit, com filtros e marcação de conferência.

Validação: 248 testes de backend, quatro testes de frontend e build Vite aprovados. A migração `2027_01_01_000001_create_student_app_feedback_table` foi aplicada somente no SQLite local. Publicação autorizada pelo usuário; acompanhar a conclusão do deploy no Railway.

## Ambiente local

Os dados de teste continuam no banco local. O acesso de teste existente usa o usuário `aluno.local`; a senha foi entregue na conversa.

Os processos PHP e Vite foram encerrados a pedido do usuário. Para retomar, iniciar `php artisan serve --host=127.0.0.1 --port=8000` e `npm run dev -- --host 127.0.0.1 --port 5173 --strictPort`.

## Trabalho preservado fora deste pacote

As alterações anteriores de mensagens continuam no stash identificado como "WNFit: preservar mensagens e alteracoes locais antes de separar portal aluno". Os arquivos locais de marketing e conhecimento não foram adicionados ao commit deste recurso.
