    async function Post(e){
    e.preventDefault();
    const formData= new formData(Form);
     console.log("Catégorie envoyée :", formData.get("id_secteur"));
     if(!id_secteur){
        alert("veuillez choisir un secteur");
        return;
    }
    const data={
        titre:Form.titre.value,
        description:Form.description.value,
        soruce:Form.source.value,
        type:Form.type.value,
    }
    formData.append("data",
        new Blob([JSON.stringify(data)],{type:"application/json"})
    );
    if(Form.fichier && Form.fichier.files.lenght>0){
    formData.append("file",Form.fichier.files[0]);

    }
    try {
                const res= await fetch("http://localhost:8080/api/ArtemsBank/posthttp://localhost:8080/api/ArtemsBank/post",{
                method:'POST',
                headers:{"Authorization":`Bearer ${token}`
                },
                body:formData
                });
                const data= await res.json();
                console.log(data);
    } catch (e) {
        console.error("erreur",e)
    }
}