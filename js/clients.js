
document.addEventListener("DOMContentLoaded", function () {

    const formClient = document.getElementById("formClient");
    const listeClients = document.getElementById("listeClients");
    const rechercheClient = document.getElementById("rechercheClient");
    const btnClient = document.getElementById("btnClient");

    let clients = [];
    let clientEnModification = null;
    async function chargerClients() {

        listeClients.innerHTML = `
            <tr>
                <td colspan="7">Chargement...</td>
            </tr>
        `;

        try {

            const reponse = await fetch("clients.php", {
                cache: "no-store"
            });

            const resultat = await reponse.json();

            if (!reponse.ok || !resultat.success) {
                throw new Error(resultat.message || "Erreur de chargement.");
            }

            clients = resultat.clients || [];

            afficherClients();

        } catch (erreur) {

            console.error(erreur);

            listeClients.innerHTML = `
                <tr>
                    <td colspan="7">${echapperHTML(erreur.message)}</td>
                </tr>
            `;
        }
    }
    function echapperHTML(valeur) {

        return String(valeur ?? "").replace(/[&<>"']/g, function (c) {

            return {
                "&": "&amp;",
                "<": "&lt;",
                ">": "&gt;",
                '"': "&quot;",
                "'": "&#039;"
            }[c];

        });
    }
    function afficherClients(filtre = "") {

        listeClients.innerHTML = "";

        const resultat = clients.filter(client => {

            const informations = [
                client.nom,
                client.type_client,
                client.telephone,
                client.email,
                client.ville
            ].join(" ").toLowerCase();

            return informations.includes(filtre.toLowerCase());
        });

        if (resultat.length === 0) {

            listeClients.innerHTML = `
                <tr>
                    <td colspan="7">Aucun client trouvé.</td>
                </tr>
            `;

        } else {

            resultat.forEach(client => {

                const ligne = document.createElement("tr");

                const valeurs = [
                    client.nom,
                    client.type_client === "entreprise"
                        ? "Entreprise" : "Particulier",
                    client.telephone,
                    client.email,
                    client.ville || "-",
                    client.statut === "actif" ? "Actif" : "Inactif"
                ];

                valeurs.forEach(valeur => {

                    const td = document.createElement("td");
                    td.textContent = valeur ?? "-";
                    ligne.appendChild(td);

                });

                const actions = document.createElement("td");

                const modifier = document.createElement("button");
                modifier.textContent = "Modifier";
                modifier.className = "action-btn edit-btn";

                modifier.addEventListener("click", function () {
                    modifierClient(client.id);
                });

                const supprimer = document.createElement("button");
                supprimer.textContent = "Supprimer";
                supprimer.className = "action-btn delete-btn";

                supprimer.addEventListener("click", function () {
                    supprimerClient(client.id);
                });

                actions.append(modifier, supprimer);
                ligne.appendChild(actions);

                listeClients.appendChild(ligne);

            });
        }
        document.getElementById("totalClients").textContent =
            clients.length;

        document.getElementById("clientsActifs").textContent =
            clients.filter(client => client.statut === "actif").length;
    }
    async function envoyerAction(donnees) {

        const reponse = await fetch("clients.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "Accept": "application/json"
            },
            body: JSON.stringify(donnees)
        });

        const resultat = await reponse.json();

        if (!reponse.ok || !resultat.success) {
            throw new Error(resultat.message || "Une erreur est survenue.");
        }

        return resultat;
    }
    formClient.addEventListener("submit", async function (event) {

        event.preventDefault();

        const client = {

            nom: document.getElementById("nomClient").value.trim(),

            type_client: document.getElementById("typeClient").value.toLowerCase(),

            ice: document.getElementById("iceClient").value.trim(),

            telephone: document.getElementById("telephoneClient").value.trim(),

            email: document.getElementById("emailClient").value.trim(),

            adresse: document.getElementById("adresseClient").value.trim(),

            ville: document.getElementById("villeClient").value.trim(),

            statut: document.getElementById("statutClient").value.toLowerCase()

        };

        try {

            btnClient.disabled = true;

            if (clientEnModification !== null) {

                await envoyerAction({
                    action: "modifier",
                    id: clientEnModification,
                    ...client
                });

                alert("Client modifié avec succès !");

            } else {

                await envoyerAction({
                    action: "ajouter",
                    ...client
                });

                alert("Client ajouté avec succès !");
            }

            clientEnModification = null;

            btnClient.textContent = "Ajouter le client";

            formClient.reset();

            await chargerClients();

        } catch (erreur) {

            alert(erreur.message);
            console.error(erreur);

        } finally {

            btnClient.disabled = false;

        }
    });
    function modifierClient(id) {

        const client = clients.find(c => String(c.id) === String(id));

        if (!client) return;

        clientEnModification = client.id;

        document.getElementById("nomClient").value = client.nom || "";

        document.getElementById("typeClient").value =
            client.type_client === "entreprise" ? "Entreprise" : "Particulier";

        document.getElementById("iceClient").value = client.ice || "";

        document.getElementById("telephoneClient").value = client.telephone || "";

        document.getElementById("emailClient").value = client.email || "";

        document.getElementById("adresseClient").value = client.adresse || "";

        document.getElementById("villeClient").value = client.ville || "";

        document.getElementById("statutClient").value =
            client.statut === "inactif" ? "Inactif" : "Actif";

        btnClient.textContent = "Enregistrer les modifications";

        window.scrollTo({
            top: 0,
            behavior: "smooth"
        });
    }
    async function supprimerClient(id) {

        if (!confirm("Voulez-vous vraiment supprimer ce client ?")) {
            return;
        }

        try {

            await envoyerAction({
                action: "supprimer",
                id: id
            });

            alert("Client supprimé avec succès !");

            await chargerClients();

        } catch (erreur) {

            alert(erreur.message);

        }
    }
    rechercheClient.addEventListener("input", function () {

        afficherClients(this.value);

    });
    chargerClients();

});
