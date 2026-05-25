import psycopg
from psycopg.rows import dict_row

def get_conn(database_url: str):
    return psycopg.connect(database_url, row_factory=dict_row)
