# 🎬 Sistema de Visualização de Filmes do Google Drive

Sistema PHP simples e elegante para visualizar e reproduzir filmes armazenados em pastas compartilhadas do Google Drive.

## ✨ Recursos

- 🔐 Autenticação OAuth2 com Google Drive
- 📁 Lista automaticamente pastas compartilhadas com você
- 🎥 Exibe todos os vídeos disponíveis nas pastas
- ▶️ Player de vídeo integrado com controles
- 💾 Salva automaticamente a posição do vídeo
- ⌨️ Atalhos de teclado para controle rápido
- 📱 Design responsivo e moderno
- 🎨 Interface bonita com gradientes e animações

## 📋 Pré-requisitos

- PHP 7.4 ou superior
- Extensão PHP cURL habilitada
- Conta Google com acesso ao Google Drive
- Pastas de filmes compartilhadas com sua conta Google

## 🚀 Configuração

### 1. Clonar/Baixar o Projeto

```bash
git clone <url-do-repositorio>
cd <nome-do-diretorio>
```

### 2. Criar Credenciais do Google Drive API

1. Acesse o [Google Cloud Console](https://console.cloud.google.com/)
2. Crie um novo projeto ou selecione um existente
3. Ative a **Google Drive API**:
   - No menu lateral, vá em "APIs e Serviços" → "Biblioteca"
   - Procure por "Google Drive API"
   - Clique em "Ativar"

4. Criar credenciais OAuth 2.0:
   - Vá em "APIs e Serviços" → "Credenciais"
   - Clique em "Criar Credenciais" → "ID do cliente OAuth"
   - Tipo de aplicativo: "Aplicativo da Web"
   - Nome: "Sistema de Filmes" (ou qualquer nome)
   - URIs de redirecionamento autorizados:
     - Adicione: `http://localhost:8000/callback.php`
     - Se usar outra porta, ajuste conforme necessário
   - Clique em "Criar"
   - **Copie o Client ID e Client Secret**

5. Configurar tela de consentimento:
   - Vá em "APIs e Serviços" → "Tela de consentimento OAuth"
   - Escolha "Externo" e clique em "Criar"
   - Preencha as informações obrigatórias
   - Em "Escopos", adicione o escopo: `https://www.googleapis.com/auth/drive.readonly`
   - Adicione seu email como usuário de teste

### 3. Configurar o Projeto

1. Copie o arquivo de configuração de exemplo:
```bash
cp config.example.php config.php
```

2. Edite o arquivo `config.php` e adicione suas credenciais:
```php
define('CLIENT_ID', 'SEU_CLIENT_ID_AQUI.apps.googleusercontent.com');
define('CLIENT_SECRET', 'SEU_CLIENT_SECRET_AQUI');
define('REDIRECT_URI', 'http://localhost:8000/callback.php');
```

3. Ajuste o `REDIRECT_URI` se você usar uma porta diferente de 8000

### 4. Verificar Permissões

Certifique-se de que o diretório tem permissões de escrita para criar o arquivo `token.json`:
```bash
chmod 755 .
```

## 🎮 Como Usar

### 1. Iniciar o Servidor PHP

```bash
php -S localhost:8000
```

Ou se preferir outra porta:
```bash
php -S localhost:3000
```

### 2. Acessar o Sistema

Abra seu navegador e acesse:
```
http://localhost:8000
```

### 3. Fazer Login

1. Clique no botão "Entrar com Google"
2. Faça login com sua conta Google
3. Autorize o aplicativo a acessar seus arquivos do Google Drive (modo leitura)
4. Você será redirecionado de volta ao sistema

### 4. Navegar pelos Filmes

- A página inicial mostra todas as pastas compartilhadas com você
- Clique em uma pasta para ver os vídeos dentro dela
- Clique em um vídeo para reproduzi-lo

### 5. Assistir Filmes

No player de vídeo, você pode:
- **Espaço**: Pausar/Reproduzir
- **F**: Ativar/Desativar tela cheia
- **M**: Mutar/Desmutar áudio
- **← →**: Retroceder/Avançar 5 segundos

O sistema salva automaticamente sua posição no vídeo!

## 📁 Estrutura do Projeto

```
.
├── index.php              # Página principal (lista de filmes e pastas)
├── login.php              # Página de login
├── callback.php           # Callback OAuth2
├── player.php             # Player de vídeo
├── logout.php             # Logout e limpeza do token
├── google-drive-api.php   # Classe para integração com Google Drive API
├── config.php             # Configurações (não versionado)
├── config.example.php     # Exemplo de configuração
├── style.css              # Estilos CSS
├── token.json             # Token de acesso (criado automaticamente)
├── .gitignore             # Arquivos ignorados pelo Git
└── README.md              # Este arquivo
```

## 🔧 Solução de Problemas

### Erro: "Client ID ou Client Secret inválido"
- Verifique se copiou corretamente as credenciais no `config.php`
- Certifique-se de que a Google Drive API está ativada no seu projeto

### Erro: "Redirect URI mismatch"
- Verifique se o `REDIRECT_URI` no `config.php` está correto
- Certifique-se de que o mesmo URI está cadastrado no Google Cloud Console
- O URI deve incluir o protocolo (http://) e a porta correta

### Não consigo ver minhas pastas/vídeos
- Certifique-se de que as pastas foram compartilhadas COM VOCÊ no Google Drive
- Verifique se os arquivos são vídeos (formatos suportados: mp4, mkv, avi, mov, etc.)

### Vídeo não carrega/reproduz
- Alguns formatos podem não ser suportados pelo navegador
- Tente converter o vídeo para MP4 (H.264)
- Verifique sua conexão com a internet

### Token expirou
- O sistema renova automaticamente o token
- Se houver problemas, faça logout e login novamente

## 🔒 Segurança

- O token de acesso é armazenado localmente em `token.json`
- O sistema tem acesso SOMENTE LEITURA aos seus arquivos
- Não compartilhe seu `config.php` ou `token.json`
- Use HTTPS em produção

## 🌟 Melhorias Futuras

Possíveis melhorias que você pode adicionar:
- [ ] Pesquisa de filmes
- [ ] Filtros por tipo/tamanho
- [ ] Legendas
- [ ] Download de filmes
- [ ] Listas de reprodução
- [ ] Favoritos
- [ ] Histórico de visualização
- [ ] Múltiplos usuários

## 📝 Licença

Este projeto é livre para uso pessoal e educacional.

## 🤝 Contribuições

Sinta-se à vontade para melhorar este projeto!

## ⚠️ Aviso Legal

Este sistema é apenas para uso pessoal com seus próprios arquivos ou arquivos que foram legalmente compartilhados com você. Respeite os direitos autorais e as leis de copyright do seu país.

## 📞 Suporte

Se encontrar problemas:
1. Verifique a seção "Solução de Problemas"
2. Revise as configurações no `config.php`
3. Verifique os logs do servidor PHP
4. Verifique as permissões de arquivo

---

Desenvolvido com ❤️ para facilitar o acesso aos seus filmes no Google Drive!
