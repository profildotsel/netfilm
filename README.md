# Drive Movie Streamer

Aplicação FastAPI para listar e reproduzir filmes diretamente de pastas do Google Drive compartilhadas com você. O serviço expõe uma API REST que mostra as pastas/vídeos compartilhados e um endpoint de streaming que respeita requisições `Range`, permitindo assistir em players como VLC, MPV ou navegadores modernos.

## Requisitos

- Python 3.11+
- Conta Google com acesso aos arquivos/pastas compartilhados
- Google Cloud Project com a Google Drive API habilitada

## Configuração

1. **Clone e instale dependências**
   ```bash
   python -m venv .venv
   source .venv/bin/activate
   pip install -r requirements.txt
   ```

2. **Crie credenciais OAuth**
   - Acesse o [Google Cloud Console](https://console.cloud.google.com/apis/credentials)
   - Crie um *OAuth Client ID* do tipo "Desktop app"
   - Baixe o JSON e salve no projeto como `credentials.json` (ou informe outro caminho via variável `GOOGLE_CLIENT_SECRETS_FILE`)

3. **Gere o token de acesso**
   ```bash
   python setup_credentials.py
   ```
   A aplicação abrirá o navegador para você autorizar o acesso aos arquivos compartilhados. Ao final será criado `token.json`.

4. **(Opcional) Defina variáveis de ambiente**
   - `GOOGLE_CLIENT_SECRETS_FILE`: caminho para o arquivo de credenciais OAuth
   - `GOOGLE_TOKEN_FILE`: caminho para salvar o token OAuth (default `token.json`)
   - `GOOGLE_SCOPES`: lista separada por vírgula com escopos Drive (default `https://www.googleapis.com/auth/drive.readonly`)
   - `GOOGLE_SHARED_FOLDER_IDS`: lista separada por vírgula de IDs de pastas que você deseja destacar
   - `GOOGLE_LIST_PAGE_SIZE`: quantidade de itens por página nas listagens (default `25`)

   Você pode criar um arquivo `.env` na raiz e preencher essas variáveis, o serviço as carregará automaticamente.

5. **Inicie o servidor**
   ```bash
   uvicorn app.main:app --reload
   ```
   A documentação interativa estará em `http://localhost:8000/docs`.

## Endpoints principais

- `GET /healthz` — verificação rápida do serviço
- `GET /api/shared/folders` — lista pastas compartilhadas com você
- `GET /api/shared/videos` — lista vídeos compartilhados diretamente (fora de pastas)
- `GET /api/folders/{folderId}/items` — lista vídeos (e, opcionalmente, subpastas) dentro de uma pasta
- `GET /api/files/{fileId}/metadata` — detalhes do arquivo escolhido
- `GET /stream/{fileId}` — stream do arquivo; suporta cabeçalho `Range`

## Assistindo aos filmes

Qualquer player capaz de lidar com URLs HTTP pode reproduzir o stream. Exemplos:

```bash
# VLC
vlc "http://localhost:8000/stream/1AbCdEfGhIjKlMn"

# MPV
mpv --cache=yes "http://localhost:8000/stream/1AbCdEfGhIjKlMn"
```

Em um navegador, basta abrir a URL do endpoint de streaming.

## Considerações de segurança

- As credenciais OAuth concedem acesso aos seus arquivos compartilhados. Guarde `credentials.json` e `token.json` em local seguro.
- O serviço não implementa autenticação própria; execute-o apenas em redes confiáveis ou adicione um proxy/ingresso com autenticação.
- O Google Drive impõe limites de taxa e download; uso intensivo pode gerar respostas `403` temporárias.

## Próximos passos sugeridos

- Criar uma interface web amigável consumindo esses endpoints
- Adicionar cache de metadados para respostas mais rápidas
- Integrar com biblioteca de mídia (ex.: Jellyfin) usando os streams como fonte
