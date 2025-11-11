# 🚀 Guia de Início Rápido

Este é um guia resumido para colocar o sistema funcionando rapidamente.

## Passo 1: Configurar Credenciais do Google

1. Acesse: https://console.cloud.google.com/
2. Crie um novo projeto
3. Ative a **Google Drive API**
4. Vá em **Credenciais** → **Criar Credenciais** → **ID do cliente OAuth**
5. Configure:
   - Tipo: Aplicativo da Web
   - URI de redirecionamento: `http://localhost:8000/callback.php`
6. Copie o **Client ID** e **Client Secret**

## Passo 2: Configurar o Projeto

```bash
# Copie o arquivo de configuração
cp config.example.php config.php

# Edite o config.php e cole suas credenciais
# Use seu editor favorito: nano, vim, vscode, etc.
nano config.php
```

Substitua:
- `SEU_CLIENT_ID_AQUI` → Cole seu Client ID
- `SEU_CLIENT_SECRET_AQUI` → Cole seu Client Secret

## Passo 3: Iniciar o Servidor

```bash
php -S localhost:8000
```

## Passo 4: Acessar o Sistema

Abra no navegador: **http://localhost:8000**

## Pronto! 🎉

Agora é só:
1. Clicar em "Entrar com Google"
2. Autorizar o acesso
3. Aproveitar seus filmes!

---

**Problemas?** Consulte o README.md completo para solução de problemas detalhada.
