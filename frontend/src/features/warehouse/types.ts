export type Warehouse = {
  id: number
  code: string
  name: string
  location: string | null
  is_active: boolean
}

export type ItemCategory = {
  id: number
  code: string
  name: string
}

export type ItemType = 'consumable' | 'asset'

export type Item = {
  id: number
  code: string
  name: string
  unit: string
  min_stock: string
  type: ItemType
  is_active: boolean
  item_category_id: number | null
  category: { id: number; name: string } | null
}

export type Supplier = {
  id: number
  code: string
  name: string
  contact: string | null
  phone: string | null
  address: string | null
  is_active: boolean
}
