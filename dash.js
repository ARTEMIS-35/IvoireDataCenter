 const container=document.getElementById("container");
        const nom=document.getElementById("nom");
        const prenom=document.getElementById("prenom");
        const score=document.getElementById("score");
        const email=document.getElementById("email");
        function display(){
            fetch("dashboard.php",{
                method:'GET',
                credentials:"include",
                headers:{
                    "Content-Type":"application/json"
                }
            })
            .then(response=>response.json())
            .then(data=>{
                console.log(data);
                if(!data.success){
                    alert(data);
                }
                    nom.textContent=data.user.nom;
                    prenom.textContent=data.user.prenom;
                    score.textContent=data.user.score_fiabilite;
                    email.textContent=data.user.email;
            
            })
            .catch(error=>console.error("erreur: ",error));
        }
        
        function getmydata(){
            fetch("mydata.php",{
                method:'GET',
                credentials:"include"
            })
            .then(response=>{
                    if(!response.ok){
                        throw new Error("erreur serveur")
                    }
                    return response.json();
                })
                .then(data=>{
                    if(!data.success){
                        console.log(data);
                        console.log("erreur de chargement verifiez")
                    }
                    console.log(data);
                    
                    data.datasets.forEach(ds => {
                        const card=document.createElement("div");
                        card.dataset.Id=ds.id_dataset;
                        card.innerHTML=`
                        <h4>${ds.titre}</h4>
                        <h4>${ds.nom_secteur}</h4>
                        <h4>${ds.type_fichier}</h4>
                        <h4>${ds.date_creation}</h4>
                        <button class="btn-update" data-id="${ds.id_dataset}">update</button>
                        <button class="btn-delete" data-id="${ds.id_dataset}">delete</button>
                    `;
                    container.appendChild(card);
                    });
                    

                })
        }
        window.onload= function (){
            display();
            getmydata();
        };

        