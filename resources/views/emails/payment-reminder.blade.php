<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Rappel de paiement - Trendiol</title>
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: 'Helvetica Neue', Arial, sans-serif; background: #f4f4f4; color: #333; }
    .wrapper { max-width: 620px; margin: 40px auto; background: #fff; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,.08); }
    .header { background: #f27a1a; padding: 32px 40px; text-align: center; }
    .header h1 { color: #fff; font-size: 26px; font-weight: 700; letter-spacing: .5px; }
    .header p { color: rgba(255,255,255,.85); margin-top: 6px; font-size: 14px; }
    .body { padding: 36px 40px; }
    .greeting { font-size: 16px; margin-bottom: 16px; color: #222; }
    .alert-box { background: #fff8f1; border-left: 4px solid #f27a1a; border-radius: 6px; padding: 16px 20px; margin-bottom: 24px; }
    .alert-box p { font-size: 14px; color: #555; line-height: 1.6; }
    .order-card { background: #f9f9f9; border: 1px solid #e8e8e8; border-radius: 8px; padding: 20px; margin-bottom: 24px; }
    .order-card h3 { font-size: 15px; font-weight: 700; color: #222; margin-bottom: 14px; border-bottom: 1px solid #e0e0e0; padding-bottom: 10px; }
    .order-row { display: flex; justify-content: space-between; font-size: 14px; padding: 5px 0; color: #444; }
    .order-row strong { color: #222; }
    .total-row { display: flex; justify-content: space-between; font-size: 17px; font-weight: 700; color: #f27a1a; margin-top: 12px; padding-top: 12px; border-top: 2px solid #e0e0e0; }
    .bank-card { background: #f0f7ff; border: 1px solid #c8ddf5; border-radius: 8px; padding: 20px; margin-bottom: 24px; }
    .bank-card h3 { font-size: 15px; font-weight: 700; color: #1a4a8a; margin-bottom: 14px; }
    .bank-row { display: flex; justify-content: space-between; font-size: 14px; padding: 6px 0; border-bottom: 1px solid #dce8f5; color: #333; }
    .bank-row:last-child { border-bottom: none; }
    .bank-row span:first-child { color: #666; }
    .bank-row strong { font-family: monospace; color: #1a4a8a; }
    .reference-box { background: #1a4a8a; color: #fff; text-align: center; border-radius: 6px; padding: 14px; margin-top: 14px; font-size: 15px; letter-spacing: 1px; }
    .cta { text-align: center; margin: 28px 0; }
    .cta a { display: inline-block; background: #f27a1a; color: #fff; text-decoration: none; font-size: 15px; font-weight: 700; padding: 14px 36px; border-radius: 8px; }
    .warning { background: #fff3cd; border: 1px solid #ffe08a; border-radius: 6px; padding: 14px 18px; font-size: 13px; color: #7a5a00; margin-bottom: 24px; line-height: 1.6; }
    .footer { background: #f4f4f4; padding: 24px 40px; text-align: center; font-size: 12px; color: #999; border-top: 1px solid #e8e8e8; }
    .footer a { color: #f27a1a; text-decoration: none; }
  </style>
</head>
<body>
<div class="wrapper">

  <!-- Header -->
  <div class="header">
    <h1>Trendiol</h1>
    <p>Votre boutique de mode en ligne</p>
  </div>

  <!-- Body -->
  <div class="body">

    <p class="greeting">Bonjour <strong>{{ $order->user->pseudo }}</strong>,</p>

    <div class="alert-box">
      <p>
        Vous avez récemment passé une commande sur <strong>Trendiol</strong>, mais nous n'avons pas encore reçu votre virement bancaire.
        Pour que votre commande soit traitée dans les meilleurs délais, nous vous invitons à effectuer le paiement dès que possible.
      </p>
    </div>

    <!-- Récap commande -->
    <div class="order-card">
      <h3>📦 Récapitulatif de votre commande</h3>
      <div class="order-row">
        <span>Numéro de commande</span>
        <strong>{{ $order->order_number }}</strong>
      </div>
      <div class="order-row">
        <span>Date de commande</span>
        <strong>{{ $order->created_at->format('d/m/Y à H:i') }}</strong>
      </div>
      <div class="order-row">
        <span>Adresse de livraison</span>
        <strong>{{ $order->address }}, {{ $order->city }}, {{ $order->country }}</strong>
      </div>
      <div class="order-row">
        <span>Nombre d'articles</span>
        <strong>{{ $order->items->count() }}</strong>
      </div>
      <div class="total-row">
        <span>Montant total à régler</span>
        <span>{{ number_format($order->total, 2, ',', ' ') }} €</span>
      </div>
    </div>

    <!-- Coordonnées bancaires -->
    <div class="bank-card">
      <h3>🏦 Coordonnées bancaires pour le virement</h3>
      <div class="bank-row">
        <span>Banque</span>
        <strong>{{ $bankInfo['bank_name'] }}</strong>
      </div>
      <div class="bank-row">
        <span>Titulaire</span>
        <strong>{{ $bankInfo['account_holder'] }}</strong>
      </div>
      <div class="bank-row">
        <span>IBAN</span>
        <strong>{{ $bankInfo['iban'] }}</strong>
      </div>
      <div class="bank-row">
        <span>BIC / SWIFT</span>
        <strong>{{ $bankInfo['bic'] }}</strong>
      </div>
      <div class="reference-box">
        Référence obligatoire : <strong>{{ $order->order_number }}</strong>
      </div>
    </div>

    <div class="warning">
      ⚠️ <strong>Important :</strong> Mentionnez impérativement la référence <strong>{{ $order->order_number }}</strong> dans le libellé de votre virement.
      Sans cette référence, nous ne pourrons pas affecter votre paiement à votre commande.
      Passé un délai de 48h sans réception du virement, votre commande sera automatiquement annulée.
    </div>

    <div class="cta">
      <a href="{{ url('/order/confirmation/' . $order->order_number) }}">
        Voir ma commande
      </a>
    </div>

    <p style="font-size:14px; color:#666; line-height:1.7;">
      Une question ? Contactez-nous à <a href="mailto:support@trendiol.com" style="color:#f27a1a;">support@trendiol.com</a>.
      Notre équipe vous répondra dans les plus brefs délais.
    </p>

  </div>

  <!-- Footer -->
  <div class="footer">
    <p>© {{ date('Y') }} Trendiol. Tous droits réservés.</p>
    <p style="margin-top:6px;">Cet email vous a été envoyé car vous avez une commande en attente de paiement.</p>
  </div>

</div>
</body>
</html>