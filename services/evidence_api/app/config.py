from pydantic_settings import BaseSettings, SettingsConfigDict
from sqlalchemy.engine import URL


class Settings(BaseSettings):
    database_host: str = "127.0.0.1"
    database_port: int = 5432
    database_name: str = "paz_salvos"
    database_user: str = "paz_python_login"
    database_password: str
    storage_root: str = r"C:\Paz_salvos\data\evidence"
    service_token: str

    model_config = SettingsConfigDict(env_file=".env", extra="ignore")

    @property
    def database_url(self) -> URL:
        return URL.create(
            drivername="postgresql+psycopg",
            username=self.database_user,
            password=self.database_password,
            host=self.database_host,
            port=self.database_port,
            database=self.database_name,
        )


settings = Settings()
