# AI/LLM Proposal – Property Research System

## 1. Workflow escolhido
O processo que mais se beneficiaria de IA é o **enriquecimento automático das propriedades** logo após o cadastro. Hoje salvamos apenas latitude, longitude e algumas informações básicas do Nominatim. É pouco contexto e exige análise manual.

## 2. Ideia de melhoria com IA
A proposta é criar um pequeno serviço que receba o endereço cadastrado e gere um **resumo inteligente** da área usando um LLM. Isso incluiria:

- descrição curta da região  
- tipo provável de zona (residencial, comercial etc.)  
- pontos de interesse próximos  
- observações úteis (ex.: “área movimentada”, “região silenciosa”)  

Isso ajudaria o usuário a entender rapidamente a propriedade sem precisar pesquisar manualmente.

## 3. Tecnologias sugeridas
Para isso, eu usaria:

- **OpenAI GPT-4 Mini** ou outro modelo pequeno (custo mais baixo)  
- **Embeddings** apenas se, no futuro, quisermos comparar propriedades semelhantes  
- Nenhum framework grande; apenas chamadas HTTP simples a partir do backend PHP  

A ideia é manter tudo simples, sem infraestrutura complexa.

## 4. Arquitetura (alto nível)
Fluxo sugerido:

1. Usuário cadastra a propriedade  
2. O backend salva no MySQL  
3. Em seguida, faz uma requisição para o endpoint de IA  
4. O LLM gera um pequeno resumo baseado em:  
   - endereço  
   - latitude/longitude  
   - texto do “display_name” do Nominatim  
5. O texto gerado é salvo numa nova coluna/tabela para consulta posterior  
6. A tela de detalhes da propriedade exibe essa análise automática

Não é necessário criar uma pipeline pesada nem bancos especializados — apenas um processo simples após o insert.

## 5. Riscos e mitigação

- **Informações incorretas (hallucination):**  
  Mitigar limitando o prompt (“não invente dados que não estejam no texto”).

- **Custo de API:**  
  Usar modelos menores e cachear respostas para o mesmo endereço.

- **Privacidade:**  
  Evitar enviar dados pessoais, apenas endereço público.

- **Disponibilidade da API:**  
  Em caso de falha, armazenar a propriedade normalmente e tentar gerar o resumo depois.

## 6. Conclusão
A ideia é adicionar um enriquecimento simples usando IA, sem alterar muito o sistema existente. Isso melhora a experiência do usuário e adiciona valor rapidamente, sem criar um projeto complexo ou caro.
