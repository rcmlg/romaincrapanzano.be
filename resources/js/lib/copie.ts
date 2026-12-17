export function copie<T>(valeur: T): T {
    return JSON.parse(JSON.stringify(valeur)) as T;
}
