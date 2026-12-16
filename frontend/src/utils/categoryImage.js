// Kategorije iz seeder-a imaju svoju ilustraciju, a one koje admin doda dobijaju opštu.
const ILLUSTRATED = ['elektronika', 'knjige', 'kuca-i-basta', 'obuca', 'odeca']

export function categoryImage(slug) {
  return ILLUSTRATED.includes(slug) ? `/images/kategorija-${slug}.svg` : '/images/kategorija.svg'
}
