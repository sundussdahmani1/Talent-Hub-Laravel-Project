import { expect, test } from '@playwright/test';

test('recruiter moves through the Vue dashboard, offers, applications and candidates', async ({ page }) => {
  await page.goto('/connexion');
  await page.getByLabel('Adresse e-mail').fill('sara@atlas.test');
  await page.getByRole('textbox', { name: 'Mot de passe' }).fill('talenthub-demo');
  await page.getByRole('button', { name: 'Se connecter' }).click();
  await expect(page).toHaveURL(/tableau-de-bord/);
  await expect(page.getByRole('heading', { name: 'Tableau de bord' })).toBeVisible();

  await page.getByRole('link', { name: 'Offres et candidatures' }).click();
  await expect(page.getByRole('heading', { name: 'Offres' })).toBeVisible();
  await page.getByRole('link', { name: 'Voir les candidatures' }).first().click();
  await expect(page.locator('.pipeline')).toBeVisible();
  const offerTitle = await page.locator('h1').innerText();
  await page.getByRole('link', { name: 'Fiche de l’offre' }).click();
  await expect(page.getByRole('heading', { name: offerTitle })).toBeVisible();
  await page.locator('.page-head').getByRole('link', { name: 'Voir les candidatures' }).click();
  await expect(page.locator('.pipeline')).toBeVisible();
  const candidateLink = page.locator('.pipeline a[href^="/candidatures/"]').first();
  const candidateName = await candidateLink.innerText();
  await candidateLink.click();
  await expect(page.getByRole('heading', { name: candidateName })).toBeVisible();

  await page.getByRole('link', { name: 'Candidats' }).click();
  await expect(page.getByRole('heading', { name: 'Candidats' })).toBeVisible();
  await expect(page.getByRole('searchbox')).toBeVisible();
  const firstCandidate = page.locator('tbody tr a[href^="/candidats/"]').first();
  const firstCandidateName = await firstCandidate.innerText();
  await firstCandidate.click();
  await expect(page.getByRole('heading', { name: firstCandidateName })).toBeVisible();
  await page.getByRole('link', { name: 'Paramètres' }).click();
  await expect(page.getByRole('heading', { name: 'Paramètres de l’entreprise' })).toBeVisible();
  await page.getByRole('link', { name: 'Profil et agenda' }).click();
  await expect(page.getByRole('heading', { name: 'Mon profil et mon agenda' })).toBeVisible();

  await page.getByRole('link', { name: 'Viviers', exact: true }).click();
  await expect(page.getByRole('heading', { name: 'Viviers de talents' })).toBeVisible();
  await page.getByRole('link', { name: 'Modèles de messages' }).click();
  await expect(page.getByRole('heading', { name: 'Modèles de messages' })).toBeVisible();
  await page.getByRole('link', { name: 'Grilles d’évaluation' }).click();
  await expect(page.getByRole('heading', { name: 'Grilles d’évaluation' })).toBeVisible();
  await page.getByRole('link', { name: 'Compétences' }).click();
  await expect(page.getByRole('heading', { name: 'Référentiel de compétences' })).toBeVisible();
  await page.getByRole('link', { name: 'Équipe' }).click();
  await expect(page.getByRole('heading', { name: 'Équipe' })).toBeVisible();
  await page.getByRole('link', { name: 'Journal d’audit' }).click();
  await expect(page.getByRole('heading', { name: 'Journal d’audit' })).toBeVisible();
  await page.getByRole('link', { name: 'Équité' }).click();
  await expect(page.getByRole('heading', { name: 'Équité du classement' })).toBeVisible();

  await page.getByRole('link', { name: 'Tableau de bord' }).click();
  await page.waitForURL(/tableau-de-bord/);
  await page.locator('.locale-select a[href$="/langue/en"]').click();
  await expect(page.locator('html')).toHaveAttribute('lang', 'en');
  await expect(page.locator('html')).toHaveAttribute('dir', 'ltr');
  await expect(page.getByRole('heading', { name: 'Dashboard' })).toBeVisible();

  await page.locator('.locale-select a[href$="/langue/ar"]').click();
  await expect(page.locator('html')).toHaveAttribute('lang', 'ar');
  await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
  await expect(page.getByRole('heading', { name: 'لوحة القيادة' })).toBeVisible();
});
