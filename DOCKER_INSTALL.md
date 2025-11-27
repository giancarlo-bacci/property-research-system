# Instalação do Docker e Docker Compose

Como o Docker não está instalado no sistema atual, aqui estão as instruções para instalá-lo:

## Ubuntu/Debian

### 1. Atualizar o sistema
```bash
sudo apt update
sudo apt upgrade -y
```

### 2. Instalar dependências
```bash
sudo apt install apt-transport-https ca-certificates curl gnupg lsb-release -y
```

### 3. Adicionar chave GPG oficial do Docker
```bash
curl -fsSL https://download.docker.com/linux/ubuntu/gpg | sudo gpg --dearmor -o /usr/share/keyrings/docker-archive-keyring.gpg
```

### 4. Adicionar repositório do Docker
```bash
echo "deb [arch=amd64 signed-by=/usr/share/keyrings/docker-archive-keyring.gpg] https://download.docker.com/linux/ubuntu $(lsb_release -cs) stable" | sudo tee /etc/apt/sources.list.d/docker.list > /dev/null
```

### 5. Instalar Docker
```bash
sudo apt update
sudo apt install docker-ce docker-ce-cli containerd.io docker-compose-plugin -y
```

### 6. Adicionar usuário ao grupo docker (opcional)
```bash
sudo usermod -aG docker $USER
newgrp docker
```

## Outras distribuições

### CentOS/RHEL/Fedora
```bash
sudo dnf install docker docker-compose -y
sudo systemctl enable --now docker
sudo usermod -aG docker $USER
```

### Arch Linux
```bash
sudo pacman -S docker docker-compose
sudo systemctl enable --now docker
sudo usermod -aG docker $USER
```

## Verificar instalação
```bash
docker --version
docker compose version
```

## Executar o projeto
Após instalação do Docker:
```bash
# No diretório do projeto
docker compose up --build -d

# Verificar status
docker compose ps

# Ver logs
docker compose logs -f
```

## Acessar aplicação
- Aplicação: http://localhost
- phpMyAdmin: http://localhost:8080