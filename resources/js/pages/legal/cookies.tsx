import LegalPage from '@/components/legal-page';

export default function Cookies() {
    return (
        <LegalPage
            title="Politique relative aux cookies"
            description="Informations sur les cookies et technologies similaires utilisés par Hirondelle-Stock."
        >
            <section>
                <h2 className="text-lg font-semibold text-foreground">
                    1. Qu'est-ce qu'un cookie ?
                </h2>
                <p>
                    Un cookie est un petit fichier enregistré sur votre appareil
                    lorsque vous consultez un site ou une application web. Il
                    peut notamment permettre de maintenir une session
                    utilisateur ou de mémoriser certaines préférences.
                </p>
            </section>

            <section>
                <h2 className="text-lg font-semibold text-foreground">
                    2. Cookies nécessaires
                </h2>
                <p>
                    Hirondelle-Stock peut utiliser des cookies techniques
                    nécessaires à l'authentification, à la sécurité et au
                    fonctionnement de l'application.
                </p>
            </section>

            <section>
                <h2 className="text-lg font-semibold text-foreground">
                    3. Cookies facultatifs
                </h2>
                <p>
                    L'utilisation éventuelle de cookies de mesure d'audience, de
                    publicité ou d'autres services tiers sera indiquée ici si
                    ces technologies sont intégrées à l'application.
                </p>
            </section>

            <section>
                <h2 className="text-lg font-semibold text-foreground">
                    4. Gestion des cookies
                </h2>
                <p>
                    Vous pouvez gérer ou supprimer les cookies depuis les
                    paramètres de votre navigateur. La désactivation des cookies
                    nécessaires peut empêcher certaines fonctionnalités de
                    fonctionner correctement.
                </p>
            </section>
        </LegalPage>
    );
}
