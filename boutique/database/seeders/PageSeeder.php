<?php

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;

class PageSeeder extends Seeder
{
    /**
     * Textes de base des pages de contenu et pages légales.
     * À relire et compléter par la cliente (RCCM, IFU, TVA, contacts réels) avant mise en ligne.
     */
    public function run(): void
    {
        $pages = [
            [
                'slug' => 'a-propos',
                'title' => 'À propos de MIXORA',
                'content' => "MIXORA est une boutique née à Porto-Novo, au Bénin.\n\nNous réunissons dans un même lieu nos six univers préférés : Beauté, Maison, Cuisine, Électro, Kids et Mode. Des articles choisis avec soin, pour les envies du quotidien comme pour les petites occasions.\n\nMille envies, une seule adresse.\n\n[À compléter : histoire de la fondatrice, photo du magasin, date de création.]",
            ],
            [
                'slug' => 'faq',
                'title' => 'Questions fréquentes',
                'content' => "COMMANDER\n- Faut-il un compte pour commander ? Non : un nom et un numéro WhatsApp suffisent. Le compte est facultatif et conserve vos commandes et adresses.\n- Comment passer commande ? Ajoutez vos articles au panier, puis « Commander » : informations, paiement, validation.\n- Puis-je commander par WhatsApp ? Oui : le bouton WhatsApp échange directement avec le magasin.\n- Comment recevoir ma commande ? En livraison ou en retrait gratuit au magasin, selon votre choix.\n\nPAIEMENT\n- Quels moyens acceptez-vous ? MTN MoMo, Celtis Money, le paiement à la livraison ou en magasin (retrait). PayPal n'est proposé que lorsqu'il est activé.\n- Quand le paiement est-il confirmé ? Après la commande, le magasin confirme le paiement avec vous sur WhatsApp. Aucun paiement en ligne n'est débité automatiquement.\n- Les prix sont-ils en FCFA ? Oui, tous les prix sont affichés en FCFA.\n\nLIVRAISON\n- Quels sont les frais ? Selon la zone choisie (Porto-Novo, Cotonou, autres villes du Bénin) ; ils sont affichés avant la validation.\n- La livraison est-elle offerte ? Oui, dès 25 000 FCFA d'achat. Le retrait en magasin est toujours gratuit.\n- Quel est le délai de livraison ? [À compléter avec la cliente.]\n- Où se trouve le magasin ? À Porto-Novo, au Bénin, ouvert de 08h à 21h.\n\nSUIVI\n- Comment suivre ma commande ? Sur « Suivre ma commande », avec la référence reçue et votre numéro de téléphone.\n- Je n'ai pas ma référence ? Elle s'affiche à la fin de la commande et vous est envoyée par email si vous en avez indiqué un.\n\nRETOURS\n- Comment se passe un retour ou un article endommagé ? Consultez la page « Retours et remboursements ». Pour un article endommagé, contactez-nous sur WhatsApp avec votre référence et une photo.\n\n[À compléter : délais, retours et échanges à valider avec la cliente.]",
            ],
            [
                'slug' => 'mentions-legales',
                'title' => 'Mentions légales',
                'content' => "ÉDITEUR DU SITE\nMIXORA - Boutique en ligne et magasin physique.\nAdresse : Porto-Novo, Bénin.\nTéléphone : [À compléter].\nEmail : contact@mixora.bj.\n\nIDENTIFICATION\nRCCM : [À compléter].\nIFU : [À compléter].\n\nHÉBERGEMENT\n[À compléter avant la mise en ligne].\n\nPROPRIÉTÉ INTELLECTUELLE\nL'ensemble des contenus de ce site (textes, photographies, logo) est la propriété de MIXORA. Toute reproduction sans autorisation est interdite.\n\nCe document doit être relu et validé par la cliente avant la mise en ligne.",
            ],
            [
                'slug' => 'cgv',
                'title' => 'Conditions générales de vente',
                'content' => "1. OBJET\nLes présentes conditions régissent les ventes conclues sur la boutique en ligne MIXORA, située à Porto-Novo, Bénin.\n\n2. PRIX\nLes prix sont indiqués en FCFA, toutes taxes comprises. Les frais de livraison sont ajoutés selon la zone choisie et affichés avant validation de la commande.\n\n3. COMMANDE\nToute commande vaut acceptation des présentes conditions. Une référence unique est attribuée à chaque commande.\n\n4. PAIEMENT\nMoyens acceptés : MTN MoMo, Celtis Money, paiement à la livraison, paiement en magasin (retrait). Le paiement Mobile Money est confirmé avec le magasin sur WhatsApp après la commande.\n\n5. LIVRAISON ET RETRAIT\nLa livraison est assurée à Porto-Novo, Cotonou et dans les autres villes du Bénin. Le retrait en magasin est gratuit, aux horaires d'ouverture (08h - 21h).\n\n6. ANNULATION\nUne commande peut être annulée avant son expédition ; les articles sont alors remis en stock.\n\n7. DROIT APPLICABLE\n[À compléter avec la cliente : droit béninois applicable, médiation, juridiction compétente.]\n\nCe document est un projet à relire et valider par la cliente.",
            ],
            [
                'slug' => 'politique-confidentialite',
                'title' => 'Politique de confidentialité',
                'content' => "DONNÉES COLLECTÉES\nLors d'une commande, nous collectons votre nom, votre numéro de téléphone, votre adresse email (facultatif) et votre adresse de livraison. La création d'un compte ajoute votre mot de passe, stocké sous forme chiffrée.\n\nUTILISATION\nCes données servent uniquement à traiter et livrer vos commandes, vous informer de leur suivi et répondre à vos demandes. Elles ne sont jamais vendues à des tiers.\n\nCONSERVATION\nLes commandes sont conservées pour des raisons comptables. Vous pouvez demander la suppression de votre compte à tout moment : vos commandes sont alors anonymisées.\n\nCOOKIES\nLe site utilise des cookies nécessaires à son fonctionnement (panier, session) et un bandeau pour recueillir votre choix.\n\nCONTACT\nPour exercer vos droits : contact@mixora.bj.\n\nCe document doit être relu et validé par la cliente.",
            ],
            [
                'slug' => 'retours-remboursements',
                'title' => 'Retours et remboursements',
                'content' => "RÉTRACTATION ET ÉCHANGES\n[À compléter avec la cliente : délai d'échange, état des articles, conditions pour les produits cosmétiques ouverts.]\n\nARTICLE DÉFECTUEUX\nEn cas d'article reçu endommagé ou non conforme, contactez le magasin sur WhatsApp dans les plus brefs délais avec votre référence de commande et une photo.\n\nREMBOURSEMENT\n[À compléter : modalités et délais de remboursement selon le moyen de paiement utilisé.]\n\nCONTACT\nWhatsApp / téléphone : [À compléter]. Email : contact@mixora.bj.\n\nCe document est un projet à relire et valider par la cliente.",
            ],
        ];

        foreach ($pages as $page) {
            Page::updateOrCreate(['slug' => $page['slug']], $page);
        }
    }
}
