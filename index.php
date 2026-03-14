<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8" />
<title>Registro de ID</title>
<meta name="viewport" content="width=device-width,initial-scale=1" />
<style>
  body {
    min-height: 100vh;
    margin: 0;
    background: linear-gradient(135deg, #e3ecfd 0%, #c8d6f5 100%);
    font-family: 'Segoe UI', Arial, sans-serif;
    display: flex;
    justify-content: center;
    align-items: center;
  }
  .container {
    background: rgba(255,255,255,0.97);
    border-radius: 20px;
    box-shadow: 0 6px 32px 0 rgba(56,115,232,0.11);
    border: 1.5px solid #e2e8f6;
    padding: 40px 32px 32px 32px;
    max-width: 600px;
    width: 95%;
  }
  h2 {
    text-align: center;
    margin-bottom: 28px;
    font-size: 2em;
    color: #223366;
    font-weight: 700;
    letter-spacing: -1px;
  }
  label {
    font-size: 1.09em;
    color: #274179;
    font-weight: 600;
    margin-bottom: 7px;
    display: block;
  }
  input[type="text"] {
    width: 94%;
    padding: 16px 16px;
    font-size: 1.3em;
    border-radius: 13px;
    border: 1.5px solid #bfc7d6;
    outline: none;
    background: #f5f8ff;
    margin-bottom: 18px;
    transition: border 0.17s, box-shadow 0.17s;
    box-shadow: 0 1px 5px 0 rgba(36,69,160,0.04);
  }
  input[type="text"]:focus {
    border: 1.5px solid #3873e8;
    box-shadow: 0 2px 12px 0 rgba(56,115,232,0.09);
  }
  .file-upload {
    position: relative;
    margin-bottom: 18px;
    width: 100%;
  }
  .file-upload input[type="file"] {
    opacity: 0;
    width: 100%;
    height: 46px;
    position: absolute;
    left: 0;
    top: 0;
    cursor: pointer;
    z-index: 2;
  }
  .file-label {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 100%;
    height: 46px;
    background: linear-gradient(135deg, #3873e8 60%, #44c2fd 100%);
    color: #fff;
    border-radius: 13px;
    font-size: 1.07em;
    font-weight: 600;
    cursor: pointer;
    transition: background 0.15s;
    border: none;
    box-shadow: 0 1px 5px 0 rgba(36,69,160,0.06);
    position: relative;
    z-index: 1;
  }
  .file-label:hover {
    background: linear-gradient(135deg, #295bb0 60%, #44c2fd 100%);
  }
  .file-name {
    margin-top: 7px;
    font-size: 0.98em;
    color: #3873e8;
    text-align: left;
    word-break: break-all;
  }
  .btn {
    width: 100%;
    background: linear-gradient(135deg, #3873e8 60%, #44c2fd 100%);
    color: #fff;
    padding: 15px 0;
    border: none;
    border-radius: 13px;
    font-size: 1.13em;
    font-weight: 600;
    cursor: pointer;
    box-shadow: 0 2px 12px 0 rgba(68,194,253,0.09);
    transition: background 0.16s, box-shadow 0.15s;
  }
  .btn:hover {
    background: linear-gradient(135deg, #2e5db8 60%, #44c2fd 100%);
    box-shadow: 0 4px 18px 0 rgba(68,194,253,0.13);
  }
  #result {
    margin-top: 24px;
    font-size: 1.14em;
    background: #e6eaf6;
    padding: 18px 14px;
    border-radius: 13px;
    text-align: center;
    color: #1a2236;
    font-weight: 500;
    white-space: pre-wrap;
  }
  @media (max-width: 500px) {
    .container { padding: 16px 6px 16px 6px; }
  }
</style>
</head>
<body>
<div class="container">
    <h2>Registro de ID</h2>
    <form id="cid-form" autocomplete="off" enctype="multipart/form-data">
        <label for="iid"></label>
        <input type="text" name="iid" id="iid" placeholder="Digite o ID de instalação" autocomplete="off" />

        <div class="file-upload">
            <label for="image" class="file-label" id="customFileLabel">Carregar arquivo (Print da Tela)</label>
            <input type="file" name="image" id="image" accept="image/*" />
            <div id="file-name" class="file-name"></div>
        </div>

        <button type="submit" class="btn">Registrar ID</button>
    </form>
    <div id="result">O resultado da identificação de confirmação será mostrado aqui...</div>
    <button id="copy-btn" class="btn" style="margin-top: 16px; display: none;">Copiar Confirmation ID</button>
</div>
<script>
document.getElementById('image').addEventListener('change', function() {
    const fileNameDiv = document.getElementById('file-name');
    const resultDiv = document.getElementById('result');
    
    // Exibe mensagem de aguarde
    resultDiv.innerText = 'Aguarde enquanto fazemos a leitura...';
    resultDiv.style.color = '#10d017';
    
    if (this.files.length > 0) {
        fileNameDiv.textContent = this.files[0].name;
    } else {
        fileNameDiv.textContent = "";
    }

    if (this.files.length === 0) return;

    let formData = new FormData();
    formData.append('image', this.files[0]);

    fetch('backend.php?action=ocr', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            if (data.success && data.iid) {
                document.getElementById('iid').value = data.iid;
                resultDiv.innerText = 'ID extraído da imagem com sucesso.Clique em Registrar ID';
                resultDiv.style.color = 'green';
            } else {
                resultDiv.innerText = "Não foi possível extrair o ID da imagem!";
                resultDiv.style.color = 'red';
            }
        })
        .catch(() => {
            resultDiv.innerText = "Erro na comunicação com o servidor.";
            resultDiv.style.color = 'red';
        });
});


document.getElementById('customFileLabel').addEventListener('click', function() {
    document.getElementById('image').click();
});

document.getElementById('cid-form').addEventListener('submit', function(e) {
    e.preventDefault();
    let formData = new FormData(this);
    const resultDiv = document.getElementById('result');
    const copyBtn = document.getElementById('copy-btn');
    resultDiv.innerText = 'Processando...';
    resultDiv.style.color = '#1a2236';
    copyBtn.style.display = 'none';

    fetch('backend.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            if (!data.success) {
                // Verifica se a resposta contém a mensagem de erro gerada no backend
            if (data.message.includes("Resposta da API inválida ou inesperada")) {
                data.message = "Id digitada incorretamente! confira a numeração digitada.";  // Mensagem personalizada
        }
                
                // Se o resultado contiver a mensagem de erro da chave inválida
        if (data.message.includes("Your Microsoft Product has exceeded the set number of activations")) {
            data.message = "Erro ao ativar Entre em contato com o suporte.";
        }
                resultDiv.innerText = "Erro: " + data.message;
                resultDiv.style.color = 'red';
                return;
            
            }
            // Se o resultado contiver a mensagem de erro da chave inválida
            if (data.result.includes("Unfortunately, we cannot complete this transaction")) {
                data.result = "A chave de produto não é válida. Entre em contato com o fornecedor para assistência.";
            }
           
            
            let msg = "CID: " + (data.result ?? 'Indefinido');
            if (data.confirmationid) {
                msg += "\nConfirmation ID: " + data.confirmationid;
                copyBtn.dataset.confirmationid = data.confirmationid;
                copyBtn.style.display = 'block';
            }

            resultDiv.innerText = msg;
            resultDiv.style.color = 'green';
        })
        .catch(() => {
            resultDiv.innerText = "Erro na comunicação com o servidor.";
            resultDiv.style.color = 'red';
        });
});

document.getElementById('copy-btn').addEventListener('click', function() {
    const confirmationId = this.dataset.confirmationid;
    if (confirmationId) {
        navigator.clipboard.writeText(confirmationId).then(() => {
            this.innerText = "Copiado!";
            setTimeout(() => this.innerText = "Copiar Confirmation ID", 2000);
        });
    }
});
</script>
<script>
// Função para obter um parâmetro específico da URL
function getParameterByName(name) {
    const urlParams = new URLSearchParams(window.location.search);
    return urlParams.get(name);
}

window.onload = function() {
    // Captura o valor do parâmetro 'iid' da URL
    const iid = getParameterByName('iid');

    // Se o parâmetro 'iid' existir, preenche o campo de texto com seu valor
    if (iid) {
        document.getElementById('iid').value = iid;
    }
};
</script>

</body>
</html>
