# Modelagem prevista

Tabela sugerida: `financial_report_histories`.

| Campo | Tipo sugerido | Observacao |
| --- | --- | --- |
| id | bigint | Chave primaria. |
| uuid | uuid/string | Identificador publico. |
| report_type | string | boleto, cartao, debito, delegacia, pix. |
| report_name | string | Nome exibido ao usuario. |
| competence | string(7) | Formato `MM/AAAA` ou normalizado conforme decisao futura. |
| validation_date | date | Data informada pelo financeiro. |
| status | string/enum | `PENDING`, `PROCESSING`, `COMPLETED`, `ERROR`. |
| requested_by | string/bigint | Usuario solicitante. |
| requested_at | datetime | Data da solicitacao. |
| started_at | datetime nullable | Inicio do job. |
| finished_at | datetime nullable | Fim do job. |
| file_name | string nullable | Nome final do Excel. |
| file_path | string nullable | Caminho no storage. |
| file_size | bigint nullable | Bytes. |
| total_records | integer nullable | Total processado. |
| error_message | text nullable | Erro sanitizado. |
| parameters | json | Parametros usados. |
| created_at | timestamp | Laravel. |
| updated_at | timestamp | Laravel. |

A migration preparatoria foi criada como contrato inicial da Fase 2. Ela sustenta o historico local da API, mas ainda nao representa processamento produtivo pronto porque as consultas financeiras, fila e geracao real de Excel continuam pendentes.
